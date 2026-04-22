@extends('layouts.app')
@section('title', 'My Signatures')
@section('page-title', 'My Signatures')

@section('header-actions')
<button onclick="document.getElementById('modal').classList.remove('hidden')"
    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
    + Add Signature
</button>
@endsection

@section('content')

{{-- Display Errors --}}
@if($errors->any())
<div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4">
    <h3 class="font-bold text-red-800 mb-2">There were errors:</h3>
    <ul class="list-disc list-inside text-red-700">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@if(session('error'))
<div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4">
    <p class="text-red-700 font-medium">{{ session('error') }}</p>
</div>
@endif

@if(session('success'))
<div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4">
    <p class="text-green-700 font-medium">{{ session('success') }}</p>
</div>
@endif

{{-- Signatures Grid --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($signatures as $sig)
    <div class="bg-white rounded-lg border shadow-sm p-5">
        <div class="flex justify-between items-start mb-3">
            <div>
                <h3 class="font-semibold">{{ $sig->name }}</h3>
                @if($sig->title)
                <p class="text-xs text-gray-500">{{ $sig->title }}</p>
                @endif
            </div>
            @if($sig->is_default)
            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">Default</span>
            @endif
        </div>

        <div class="bg-gray-50 rounded p-4 mb-3 flex items-center justify-center" style="min-height: 100px;">
            <img src="{{ asset('storage/' . $sig->signature_path) }}"
                alt="{{ $sig->name }}"
                class="max-h-20 max-w-full"
                onerror="this.parentElement.innerHTML='<span class=\'text-red-500 text-xs\'>Image not found</span>'">
        </div>

        <div class="text-xs text-gray-400 mb-3">
            {{ ucfirst(str_replace('_', ' ', $sig->signature_type)) }} ·
            {{ $sig->created_at->diffForHumans() }}
        </div>

        <div class="flex gap-2 flex-wrap text-xs">
            @if(!$sig->is_default)
            <form method="POST" action="{{ route('signatures.make-default', $sig) }}" class="inline">
                @csrf
                <button type="submit" class="text-blue-600 hover:underline">Set Default</button>
            </form>
            @endif

            <form method="POST" action="{{ route('signatures.destroy', $sig) }}"
                class="inline ml-auto"
                onsubmit="return confirm('Delete this signature?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-red-600 hover:underline">Delete</button>
            </form>
        </div>
    </div>
    @empty
    <div class="col-span-3 text-center py-20 text-gray-400">
        <p class="text-lg mb-2">No signatures yet</p>
        <button onclick="document.getElementById('modal').classList.remove('hidden')"
            class="text-blue-600 hover:underline">
            Create your first signature
        </button>
    </div>
    @endforelse
</div>

{{-- Modal --}}
<div id="modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-2xl w-full max-h-screen overflow-y-auto">
        <form method="POST" action="{{ route('signatures.store') }}" enctype="multipart/form-data" id="sig-form">
            @csrf

            {{-- Header --}}
            <div class="flex justify-between items-center p-6 border-b">
                <h3 class="text-lg font-bold">Create Signature</h3>
                <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-700">✕</button>
            </div>

            {{-- Body --}}
            <div class="p-6 space-y-4">

                {{-- Method Selection --}}
                <div>
                    <label class="block font-medium mb-2">Choose Method:</label>
                    <div class="flex gap-3">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="signature_type" value="upload" checked onchange="switchMethod('upload')" class="sr-only peer">
                            <div class="border-2 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded p-3 text-center">
                                <div class="text-2xl mb-1">📤</div>
                                <div class="text-sm font-medium">Upload</div>
                            </div>
                        </label>

                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="signature_type" value="draw" onchange="switchMethod('draw')" class="sr-only peer">
                            <div class="border-2 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded p-3 text-center">
                                <div class="text-2xl mb-1">✏️</div>
                                <div class="text-sm font-medium">Draw</div>
                            </div>
                        </label>

                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="signature_type" value="type" onchange="switchMethod('type')" class="sr-only peer">
                            <div class="border-2 peer-checked:border-blue-500 peer-checked:bg-blue-50 rounded p-3 text-center">
                                <div class="text-2xl mb-1">⌨️</div>
                                <div class="text-sm font-medium">Type</div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Name & Title --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Primary"
                            class="w-full border rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Title</label>
                        <input type="text" name="title" placeholder="e.g., HR Manager"
                            class="w-full border rounded px-3 py-2">
                    </div>
                </div>

                {{-- Upload --}}
                <div id="upload-method">
                    <label class="block text-sm font-medium mb-1">Select Image File</label>
                    <input type="file" name="signature_file" accept="image/png,image/jpeg,image/jpg"
                        class="w-full border rounded px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">PNG or JPG, max 1MB</p>
                </div>

                {{-- Draw --}}
                <div id="draw-method" class="hidden">
                    <label class="block text-sm font-medium mb-2">Draw Your Signature</label>
                    <canvas id="canvas" width="600" height="200"
                        class="border-2 w-full cursor-crosshair bg-white rounded"></canvas>
                    <input type="hidden" name="signature_data" id="canvas-data">
                    <button type="button" onclick="clearCanvas()"
                        class="mt-2 text-sm px-3 py-1 border rounded hover:bg-gray-100">
                        Clear
                    </button>
                    <p class="text-xs text-gray-500 mt-1">Draw using your mouse or touchscreen</p>
                </div>

                {{-- Type --}}
                <div id="type-method" class="hidden">
                    <label class="block text-sm font-medium mb-1">Type Your Name</label>
                    <input type="text" name="typed_signature" id="typed-text"
                        placeholder="John Doe" oninput="updatePreview()"
                        class="w-full border rounded px-3 py-2 mb-3">

                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div>
                            <label class="block text-xs mb-1">Font Size</label>
                            <input type="number" name="font_size" id="font-size" value="48" min="24" max="100"
                                oninput="updatePreview()"
                                class="w-full border rounded px-2 py-1">
                        </div>
                        <div>
                            <label class="block text-xs mb-1">Color</label>
                            <input type="color" name="font_color" id="font-color" value="#000000"
                                oninput="updatePreview()"
                                class="w-full h-9 border rounded">
                        </div>
                    </div>

                    <div id="preview" class="bg-gray-50 rounded p-6 text-center" style="min-height: 100px; display: flex; align-items: center; justify-content: center;">
                        <span class="text-gray-400">Type your name above</span>
                    </div>
                </div>

                {{-- Default --}}
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_default" value="1" id="default" class="rounded">
                    <label for="default" class="text-sm">Set as default signature</label>
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex gap-3 p-6 border-t bg-gray-50">
                <button type="button" onclick="closeModal()"
                    class="flex-1 border py-2 rounded hover:bg-gray-100">
                    Cancel
                </button>
                <button type="submit"
                    class="flex-1 bg-blue-600 text-white py-2 rounded hover:bg-blue-700">
                    Create Signature
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let canvas, ctx, drawing = false;

    function closeModal() {
        document.getElementById('modal').classList.add('hidden');
        document.getElementById('sig-form').reset();
        switchMethod('upload');
    }

    function switchMethod(method) {
        document.getElementById('upload-method').classList.add('hidden');
        document.getElementById('draw-method').classList.add('hidden');
        document.getElementById('type-method').classList.add('hidden');
        document.getElementById(method + '-method').classList.remove('hidden');

        if (method === 'draw') {
            setTimeout(initCanvas, 100);
        }
    }

    function initCanvas() {
        canvas = document.getElementById('canvas');
        if (!canvas) return;

        ctx = canvas.getContext('2d');
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';

        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', draw);
        canvas.addEventListener('mouseup', stopDraw);
        canvas.addEventListener('touchstart', (e) => {
            e.preventDefault();
            startDraw(e.touches[0]);
        });
        canvas.addEventListener('touchmove', (e) => {
            e.preventDefault();
            if (drawing) draw(e.touches[0]);
        });
        canvas.addEventListener('touchend', stopDraw);
    }

    function startDraw(e) {
        drawing = true;
        const rect = canvas.getBoundingClientRect();
        ctx.beginPath();
        ctx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
    }

    function draw(e) {
        if (!drawing) return;
        const rect = canvas.getBoundingClientRect();
        ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
        ctx.stroke();
    }

    function stopDraw() {
        if (drawing) {
            drawing = false;
            document.getElementById('canvas-data').value = canvas.toDataURL('image/png');
            console.log('Canvas saved, data length:', document.getElementById('canvas-data').value.length);
        }
    }

    function clearCanvas() {
        if (ctx && canvas) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            document.getElementById('canvas-data').value = '';
        }
    }

    function updatePreview() {
        const text = document.getElementById('typed-text').value;
        const size = document.getElementById('font-size').value;
        const color = document.getElementById('font-color').value;
        const preview = document.getElementById('preview');

        if (text) {
            preview.innerHTML = `<span style="font-size: ${size}px; color: ${color}; font-family: cursive;">${text}</span>`;
        } else {
            preview.innerHTML = '<span class="text-gray-400">Type your name above</span>';
        }
    }

    // Validate before submit
    document.getElementById('sig-form').addEventListener('submit', function(e) {
        const type = document.querySelector('input[name="signature_type"]:checked').value;

        if (type === 'draw') {
            const data = document.getElementById('canvas-data').value;
            if (!data) {
                e.preventDefault();
                alert('Please draw your signature first');
                return false;
            }
        }

        console.log('Form submitting with type:', type);
    });
</script>
@endpush