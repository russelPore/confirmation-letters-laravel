<?php

namespace App\Http\Controllers;

use App\Models\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SignatureController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $signatures = Auth::user()->signatures()
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->get();

        return view('settings.signatures', compact('signatures'));
    }

    public function store(Request $request)
    {
        // Log everything for debugging
        Log::info('Signature store attempt', [
            'user_id' => Auth::id(),
            'request_data' => $request->except(['signature_file', 'signature_data']),
            'has_file' => $request->hasFile('signature_file'),
            'signature_type' => $request->signature_type,
        ]);

        try {
            // Basic validation
            $validated = $request->validate([
                'name' => 'required|string|max:200',
                'title' => 'nullable|string|max:200',
                'signature_type' => 'required|in:upload,draw,type',
            ]);

            Log::info('Validation passed', $validated);

            // Ensure storage directory exists
            $storagePath = storage_path('app/public/signatures');
            if (!is_dir($storagePath)) {
                Log::info('Creating signatures directory');
                mkdir($storagePath, 0775, true);
            }

            // Process based on type
            $signaturePath = null;

            if ($request->signature_type === 'upload') {
                $signaturePath = $this->handleUploadSimple($request);
            } elseif ($request->signature_type === 'draw') {
                $signaturePath = $this->handleDrawSimple($request);
            } elseif ($request->signature_type === 'type') {
                $signaturePath = $this->handleTypeSimple($request);
            }

            if (!$signaturePath) {
                throw new \Exception('Failed to process signature');
            }

            Log::info('Signature processed', ['path' => $signaturePath]);

            // Create database record
            $signature = Auth::user()->signatures()->create([
                'name' => $validated['name'],
                'title' => $validated['title'] ?? null,
                'signature_path' => $signaturePath,
                'signature_type' => $validated['signature_type'],
                'is_default' => $request->boolean('is_default'),
                'is_active' => true,
                'metadata' => [],
            ]);

            Log::info('Signature created in database', ['id' => $signature->id]);

            // Set as default if requested
            if ($signature->is_default) {
                Auth::user()->signatures()
                    ->where('id', '!=', $signature->id)
                    ->update(['is_default' => false]);
            }

            return redirect()
                ->route('signatures.index')
                ->with('success', 'Signature created successfully!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed', ['errors' => $e->errors()]);
            throw $e;
        } catch (\Exception $e) {
            Log::error('Signature creation failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    private function handleUploadSimple(Request $request): string
    {
        $request->validate([
            'signature_file' => 'required|image|mimes:png,jpg,jpeg|max:1024'
        ]);

        $file = $request->file('signature_file');

        Log::info('Uploading file', [
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime' => $file->getMimeType(),
        ]);

        $filename = 'sig_' . Auth::id() . '_' . time() . '.' . $file->extension();
        $path = $file->storeAs('signatures', $filename, 'public');

        Log::info('File stored', ['path' => $path]);

        return $path;
    }

    private function handleDrawSimple(Request $request): string
    {
        $request->validate([
            'signature_data' => 'required|string'
        ]);

        $data = $request->signature_data;

        Log::info('Processing drawn signature', [
            'data_length' => strlen($data),
            'data_prefix' => substr($data, 0, 30),
        ]);

        // Remove data URL prefix
        if (str_contains($data, ',')) {
            $data = explode(',', $data)[1];
        }

        $imageData = base64_decode($data);

        if ($imageData === false) {
            throw new \Exception('Failed to decode base64 data');
        }

        Log::info('Decoded image data', ['size' => strlen($imageData)]);

        $filename = 'sig_drawn_' . Auth::id() . '_' . time() . '.png';
        $path = 'signatures/' . $filename;

        Storage::disk('public')->put($path, $imageData);

        if (!Storage::disk('public')->exists($path)) {
            throw new \Exception('Failed to save drawn signature to storage');
        }

        Log::info('Drawn signature saved', ['path' => $path]);

        return $path;
    }

    private function handleTypeSimple(Request $request): string
    {
        $request->validate([
            'typed_signature' => 'required|string|max:200',
            'font_size' => 'nullable|integer|min:24|max:100',
            'font_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $text = $request->typed_signature;
        $fontSize = $request->input('font_size', 48);
        $fontColor = $request->input('font_color', '#000000');

        Log::info('Creating typed signature', [
            'text' => $text,
            'size' => $fontSize,
            'color' => $fontColor,
        ]);

        // Check if GD is available
        if (!function_exists('imagecreatetruecolor')) {
            throw new \Exception('GD library is not installed. Cannot create typed signatures.');
        }

        list($r, $g, $b) = sscanf($fontColor, "#%02x%02x%02x");

        $width = 600;
        $height = 150;

        $image = imagecreatetruecolor($width, $height);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 255, 255, 255, 127);
        imagefill($image, 0, 0, $transparent);

        $textColor = imagecolorallocate($image, $r, $g, $b);

        // Use largest built-in font
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($text);
        $textHeight = imagefontheight($font);

        $x = max(0, ($width - $textWidth) / 2);
        $y = max(0, ($height - $textHeight) / 2);

        imagestring($image, $font, (int)$x, (int)$y, $text, $textColor);

        $filename = 'sig_typed_' . Auth::id() . '_' . time() . '.png';
        $fullPath = storage_path('app/public/signatures/' . $filename);

        $saved = imagepng($image, $fullPath);
        imagedestroy($image);

        if (!$saved || !file_exists($fullPath)) {
            throw new \Exception('Failed to save typed signature image');
        }

        Log::info('Typed signature created', ['path' => 'signatures/' . $filename]);

        return 'signatures/' . $filename;
    }

    public function makeDefault(Signature $signature)
    {
        if ($signature->user_id !== Auth::id()) {
            abort(403);
        }

        Auth::user()->signatures()->update(['is_default' => false]);
        $signature->update(['is_default' => true]);

        return back()->with('success', 'Default signature updated.');
    }

    public function toggleActive(Signature $signature)
    {
        if ($signature->user_id !== Auth::id()) {
            abort(403);
        }

        $signature->update(['is_active' => !$signature->is_active]);
        return back()->with('success', 'Signature updated.');
    }

    public function destroy(Signature $signature)
    {
        if ($signature->user_id !== Auth::id()) {
            abort(403);
        }

        if ($signature->is_default && Auth::user()->signatures()->count() > 1) {
            return back()->with('error', 'Cannot delete default signature.');
        }

        if ($signature->signature_path) {
            Storage::disk('public')->delete($signature->signature_path);
        }

        $signature->delete();

        return back()->with('success', 'Signature deleted.');
    }
}
