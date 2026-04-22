import Quill from 'quill';
import 'quill/dist/quill.snow.css';

// Custom placeholder button
const placeholderButton = {
    render(node, placeholders) {
        const button = document.createElement('span');
        button.className = 'ql-formats';
        
        const select = document.createElement('select');
        select.className = 'ql-placeholder-select';
        
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Insert Placeholder';
        select.appendChild(defaultOption);
        
        Object.entries(placeholders).forEach(([group, tokens]) => {
            const optgroup = document.createElement('optgroup');
            optgroup.label = group;
            
            Object.entries(tokens).forEach(([token, desc]) => {
                const option = document.createElement('option');
                option.value = token;
                option.textContent = token;
                option.title = desc;
                optgroup.appendChild(option);
            });
            
            select.appendChild(optgroup);
        });
        
        button.appendChild(select);
        node.appendChild(button);
        
        return button;
    }
};

export function initQuillEditor(elementId, placeholders, initialContent = '') {
    const container = document.getElementById(elementId);
    if (!container) return null;
    
    // Toolbar configuration
    const toolbarOptions = [
        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
        [{ 'font': [] }],
        [{ 'size': ['small', false, 'large', 'huge'] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'color': [] }, { 'background': [] }],
        [{ 'script': 'sub'}, { 'script': 'super' }],
        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
        [{ 'indent': '-1'}, { 'indent': '+1' }],
        [{ 'align': [] }],
        ['blockquote', 'code-block'],
        ['link', 'image'],
        ['clean'],
        ['placeholder-dropdown'] // Custom placeholder dropdown
    ];
    
    // Custom toolbar with placeholder dropdown
    const toolbarContainer = document.createElement('div');
    toolbarContainer.id = `${elementId}-toolbar`;
    container.parentNode.insertBefore(toolbarContainer, container);
    
    // Build toolbar HTML
    const toolbar = document.createElement('div');
    toolbar.className = 'ql-toolbar ql-snow';
    
    // Add standard Quill toolbar
    const standardToolbar = `
        <span class="ql-formats">
            <select class="ql-header">
                <option value="1">Heading 1</option>
                <option value="2">Heading 2</option>
                <option value="3">Heading 3</option>
                <option selected>Normal</option>
            </select>
            <select class="ql-font"></select>
            <select class="ql-size">
                <option value="small">Small</option>
                <option selected>Normal</option>
                <option value="large">Large</option>
                <option value="huge">Huge</option>
            </select>
        </span>
        <span class="ql-formats">
            <button class="ql-bold"></button>
            <button class="ql-italic"></button>
            <button class="ql-underline"></button>
            <button class="ql-strike"></button>
        </span>
        <span class="ql-formats">
            <select class="ql-color"></select>
            <select class="ql-background"></select>
        </span>
        <span class="ql-formats">
            <button class="ql-list" value="ordered"></button>
            <button class="ql-list" value="bullet"></button>
            <button class="ql-indent" value="-1"></button>
            <button class="ql-indent" value="+1"></button>
        </span>
        <span class="ql-formats">
            <select class="ql-align"></select>
        </span>
        <span class="ql-formats">
            <button class="ql-link"></button>
            <button class="ql-image"></button>
            <button class="ql-blockquote"></button>
            <button class="ql-code-block"></button>
        </span>
        <span class="ql-formats">
            <button class="ql-clean"></button>
        </span>
    `;
    
    toolbar.innerHTML = standardToolbar;
    
    // Add custom placeholder dropdown
    const placeholderSpan = document.createElement('span');
    placeholderSpan.className = 'ql-formats';
    
    const placeholderSelect = document.createElement('select');
    placeholderSelect.className = 'ql-placeholder';
    
    const defaultOpt = document.createElement('option');
    defaultOpt.value = '';
    defaultOpt.textContent = '📌 Insert Placeholder';
    placeholderSelect.appendChild(defaultOpt);
    
    Object.entries(placeholders).forEach(([group, tokens]) => {
        const optgroup = document.createElement('optgroup');
        optgroup.label = group;
        
        Object.entries(tokens).forEach(([token, desc]) => {
            const option = document.createElement('option');
            option.value = token;
            option.textContent = token;
            option.title = desc;
            optgroup.appendChild(option);
        });
        
        placeholderSelect.appendChild(optgroup);
    });
    
    placeholderSpan.appendChild(placeholderSelect);
    toolbar.appendChild(placeholderSpan);
    
    toolbarContainer.appendChild(toolbar);
    
    // Initialize Quill
    const quill = new Quill(container, {
        theme: 'snow',
        modules: {
            toolbar: toolbar
        }
    });
    
    // Set initial content
    if (initialContent) {
        quill.root.innerHTML = initialContent;
    }
    
    // Handle placeholder insertion
    placeholderSelect.addEventListener('change', function() {
        if (this.value) {
            const range = quill.getSelection(true);
            quill.insertText(range.index, this.value);
            this.value = ''; // Reset dropdown
        }
    });
    
    // Sync content to hidden field
    const hiddenField = document.getElementById('content-field');
    if (hiddenField) {
        quill.on('text-change', function() {
            hiddenField.value = quill.root.innerHTML;
        });
        
        // Initial sync
        hiddenField.value = quill.root.innerHTML;
    }
    
    return quill;
}

window.initQuillEditor = initQuillEditor;