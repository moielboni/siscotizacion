// ===== PDF.js Configuration =====
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

// ===== State Management =====
const state = {
    pdfFile: null,
    pdfDoc: null,
    format: 'png',
    quality: 0.92,
    scale: 2.0,
    images: []
};

// ===== DOM Elements =====
const elements = {
    uploadArea: document.getElementById('uploadArea'),
    fileInput: document.getElementById('fileInput'),
    selectFileBtn: document.getElementById('selectFileBtn'),
    controlsSection: document.getElementById('controlsSection'),
    formatSelect: document.getElementById('formatSelect'),
    qualitySlider: document.getElementById('qualitySlider'),
    qualityValue: document.getElementById('qualityValue'),
    qualityGroup: document.getElementById('qualityGroup'),
    scaleSlider: document.getElementById('scaleSlider'),
    scaleValue: document.getElementById('scaleValue'),
    convertBtn: document.getElementById('convertBtn'),
    progressSection: document.getElementById('progressSection'),
    progressText: document.getElementById('progressText'),
    progressPercent: document.getElementById('progressPercent'),
    progressFill: document.getElementById('progressFill'),
    previewSection: document.getElementById('previewSection'),
    previewGrid: document.getElementById('previewGrid'),
    downloadAllBtn: document.getElementById('downloadAllBtn')
};

// ===== Event Listeners =====
function initEventListeners() {
    // File selection
    elements.selectFileBtn.addEventListener('click', () => elements.fileInput.click());
    elements.fileInput.addEventListener('change', handleFileSelect);

    // Drag and drop
    elements.uploadArea.addEventListener('click', () => elements.fileInput.click());
    elements.uploadArea.addEventListener('dragover', handleDragOver);
    elements.uploadArea.addEventListener('dragleave', handleDragLeave);
    elements.uploadArea.addEventListener('drop', handleDrop);

    // Controls
    elements.formatSelect.addEventListener('change', handleFormatChange);
    elements.qualitySlider.addEventListener('input', handleQualityChange);
    elements.scaleSlider.addEventListener('input', handleScaleChange);
    elements.convertBtn.addEventListener('click', handleConvert);
    elements.downloadAllBtn.addEventListener('click', handleDownloadAll);
}

// ===== File Handling =====
function handleFileSelect(event) {
    const file = event.target.files[0];
    if (file && file.type === 'application/pdf') {
        loadPDF(file);
    } else {
        showError('Por favor selecciona un archivo PDF válido');
    }
}

function handleDragOver(event) {
    event.preventDefault();
    elements.uploadArea.classList.add('drag-over');
}

function handleDragLeave(event) {
    event.preventDefault();
    elements.uploadArea.classList.remove('drag-over');
}

function handleDrop(event) {
    event.preventDefault();
    elements.uploadArea.classList.remove('drag-over');

    const file = event.dataTransfer.files[0];
    if (file && file.type === 'application/pdf') {
        loadPDF(file);
    } else {
        showError('Por favor arrastra un archivo PDF válido');
    }
}

// ===== PDF Loading =====
async function loadPDF(file) {
    try {
        state.pdfFile = file;
        const arrayBuffer = await file.arrayBuffer();
        state.pdfDoc = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;

        // Show controls
        elements.controlsSection.style.display = 'block';
        elements.previewSection.style.display = 'none';

        // Update UI
        const uploadContent = elements.uploadArea.querySelector('.upload-content');
        uploadContent.innerHTML = `
            <svg class="upload-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M9 12H15M12 9V15M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <h2>PDF Cargado</h2>
            <p>${file.name}</p>
            <p style="color: var(--text-tertiary); font-size: 0.875rem; margin-top: 0.5rem;">
                ${state.pdfDoc.numPages} página${state.pdfDoc.numPages > 1 ? 's' : ''}
            </p>
            <button class="btn-primary" id="changeFileBtn" style="margin-top: 1rem;">Cambiar Archivo</button>
        `;

        // Re-attach event listener for change file button
        document.getElementById('changeFileBtn').addEventListener('click', (e) => {
            e.stopPropagation();
            elements.fileInput.click();
        });

    } catch (error) {
        console.error('Error loading PDF:', error);
        showError('Error al cargar el PDF. Por favor intenta con otro archivo.');
    }
}

// ===== Control Handlers =====
function handleFormatChange(event) {
    state.format = event.target.value;

    // Show/hide quality slider based on format
    if (state.format === 'jpeg') {
        elements.qualityGroup.style.display = 'block';
    } else {
        elements.qualityGroup.style.display = 'none';
    }
}

function handleQualityChange(event) {
    state.quality = event.target.value / 100;
    elements.qualityValue.textContent = event.target.value;
}

function handleScaleChange(event) {
    state.scale = parseFloat(event.target.value);
    elements.scaleValue.textContent = state.scale.toFixed(1);
}

// ===== PDF to Image Conversion =====
async function handleConvert() {
    if (!state.pdfDoc) return;

    try {
        // Reset state
        state.images = [];
        elements.previewGrid.innerHTML = '';

        // Show progress
        elements.progressSection.style.display = 'block';
        elements.previewSection.style.display = 'none';
        elements.convertBtn.disabled = true;

        const numPages = state.pdfDoc.numPages;

        for (let pageNum = 1; pageNum <= numPages; pageNum++) {
            // Update progress
            const progress = Math.round((pageNum / numPages) * 100);
            updateProgress(`Convirtiendo página ${pageNum} de ${numPages}...`, progress);

            // Render page
            const page = await state.pdfDoc.getPage(pageNum);
            const viewport = page.getViewport({ scale: state.scale });

            // Create canvas
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            canvas.width = viewport.width;
            canvas.height = viewport.height;

            // Render PDF page to canvas
            await page.render({
                canvasContext: context,
                viewport: viewport
            }).promise;

            // Convert canvas to image
            const imageData = await canvasToImage(canvas, pageNum);
            state.images.push(imageData);

            // Add to preview
            addPreviewItem(imageData, pageNum);
        }

        // Hide progress, show preview
        elements.progressSection.style.display = 'none';
        elements.previewSection.style.display = 'block';
        elements.convertBtn.disabled = false;

    } catch (error) {
        console.error('Error converting PDF:', error);
        showError('Error al convertir el PDF. Por favor intenta de nuevo.');
        elements.progressSection.style.display = 'none';
        elements.convertBtn.disabled = false;
    }
}

// ===== Canvas to Image Conversion =====
function canvasToImage(canvas, pageNum) {
    return new Promise((resolve) => {
        const mimeType = state.format === 'png' ? 'image/png' : 'image/jpeg';
        const quality = state.format === 'jpeg' ? state.quality : undefined;

        canvas.toBlob((blob) => {
            const url = URL.createObjectURL(blob);
            const extension = state.format === 'png' ? 'png' : 'jpg';
            const filename = `page-${pageNum}.${extension}`;

            resolve({
                blob,
                url,
                filename,
                pageNum,
                size: formatFileSize(blob.size)
            });
        }, mimeType, quality);
    });
}

// ===== Preview Management =====
function addPreviewItem(imageData, pageNum) {
    const item = document.createElement('div');
    item.className = 'preview-item';
    item.style.animationDelay = `${(pageNum - 1) * 0.05}s`;

    item.innerHTML = `
        <div class="preview-image-wrapper">
            <img src="${imageData.url}" alt="Página ${pageNum}" class="preview-image">
        </div>
        <div class="preview-info">
            <span class="preview-page">Página ${pageNum}</span>
            <span class="preview-size">${imageData.size}</span>
        </div>
        <button class="btn-download" data-index="${pageNum - 1}">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M21 15V19C21 19.5304 20.7893 20.0391 20.4142 20.4142C20.0391 20.7893 19.5304 21 19 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M7 10L12 15L17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M12 15V3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Descargar
        </button>
    `;

    // Add download event listener
    const downloadBtn = item.querySelector('.btn-download');
    downloadBtn.addEventListener('click', () => {
        const index = parseInt(downloadBtn.dataset.index);
        downloadImage(state.images[index]);
    });

    elements.previewGrid.appendChild(item);
}

// ===== Download Functions =====
function downloadImage(imageData) {
    const link = document.createElement('a');
    link.href = imageData.url;
    link.download = imageData.filename;
    link.click();
}

async function handleDownloadAll() {
    if (state.images.length === 0) return;

    try {
        elements.downloadAllBtn.disabled = true;
        elements.downloadAllBtn.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                <path d="M12 6V12L16 14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            Preparando...
        `;

        // Create ZIP file
        const zip = new JSZip();

        for (const imageData of state.images) {
            zip.file(imageData.filename, imageData.blob);
        }

        const zipBlob = await zip.generateAsync({ type: 'blob' });

        // Download ZIP
        const link = document.createElement('a');
        link.href = URL.createObjectURL(zipBlob);
        link.download = `pdf-images-${Date.now()}.zip`;
        link.click();

        // Reset button
        elements.downloadAllBtn.disabled = false;
        elements.downloadAllBtn.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M21 15V19C21 19.5304 20.7893 20.0391 20.4142 20.4142C20.0391 20.7893 19.5304 21 19 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M7 10L12 15L17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M12 15V3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Descargar Todas
        `;

    } catch (error) {
        console.error('Error creating ZIP:', error);
        showError('Error al crear el archivo ZIP. Por favor intenta de nuevo.');
        elements.downloadAllBtn.disabled = false;
    }
}

// ===== Progress Updates =====
function updateProgress(text, percent) {
    elements.progressText.textContent = text;
    elements.progressPercent.textContent = `${percent}%`;
    elements.progressFill.style.width = `${percent}%`;
}

// ===== Utility Functions =====
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function showError(message) {
    alert(message);
}

// ===== Initialize Application =====
document.addEventListener('DOMContentLoaded', () => {
    initEventListeners();

    // Initialize quality group visibility
    if (state.format === 'png') {
        elements.qualityGroup.style.display = 'none';
    }
});
