/**
 * Bulk Plugin Installer - Admin JavaScript
 *
 * @package BulkPluginInstaller
 */

(function() {
    'use strict';

    // State
    const state = {
        files: [],
        queue: [],
        currentIndex: 0,
        isInstalling: false,
        isUploading: false,
        autoActivate: false
    };

    // DOM Elements
    const elements = {
        uploadArea: document.getElementById('bpi-upload-area'),
        fileInput: document.getElementById('bpi-file-input'),
        fileList: document.getElementById('bpi-file-list'),
        fileCount: document.getElementById('bpi-file-count'),
        emptyMessage: document.getElementById('bpi-empty-message'),
        installBtn: document.getElementById('bpi-install-btn'),
        clearBtn: document.getElementById('bpi-clear-btn'),
        autoActivateCheckbox: document.getElementById('bpi-auto-activate'),
        logContainer: document.getElementById('bpi-log-container'),
        logList: document.getElementById('bpi-log-list'),
        progressFill: document.getElementById('bpi-progress-fill'),
        progressText: document.getElementById('bpi-progress-text'),
        summary: document.getElementById('bpi-summary'),
        completeActions: document.getElementById('bpi-complete-actions'),
        newInstallBtn: document.getElementById('bpi-new-install-btn'),
        uploadOverlay: document.getElementById('bpi-upload-overlay'),
        uploadProgress: document.getElementById('bpi-upload-progress')
    };

    /**
     * Initialize the plugin
     */
    function init() {
        bindEvents();
    }

    /**
     * Bind event listeners
     */
    function bindEvents() {
        // Drag and drop events
        elements.uploadArea.addEventListener('dragover', handleDragOver);
        elements.uploadArea.addEventListener('dragleave', handleDragLeave);
        elements.uploadArea.addEventListener('drop', handleDrop);
        elements.uploadArea.addEventListener('click', () => {
            if (!state.isUploading && !state.isInstalling) {
                elements.fileInput.click();
            }
        });

        // File input change
        elements.fileInput.addEventListener('change', handleFileSelect);

        // Button clicks
        elements.installBtn.addEventListener('click', startInstallation);
        elements.clearBtn.addEventListener('click', clearQueue);
        elements.newInstallBtn.addEventListener('click', resetInterface);

        // Auto-activate checkbox
        elements.autoActivateCheckbox.addEventListener('change', (e) => {
            state.autoActivate = e.target.checked;
        });
    }

    /**
     * Handle drag over
     */
    function handleDragOver(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!state.isUploading && !state.isInstalling) {
            elements.uploadArea.classList.add('bpi-dragover');
        }
    }

    /**
     * Handle drag leave
     */
    function handleDragLeave(e) {
        e.preventDefault();
        e.stopPropagation();
        elements.uploadArea.classList.remove('bpi-dragover');
    }

    /**
     * Handle drop
     */
    function handleDrop(e) {
        e.preventDefault();
        e.stopPropagation();
        elements.uploadArea.classList.remove('bpi-dragover');

        if (state.isUploading || state.isInstalling) {
            return;
        }

        const files = e.dataTransfer.files;
        processFiles(files);
    }

    /**
     * Handle file select
     */
    function handleFileSelect(e) {
        const files = e.target.files;
        processFiles(files);
        e.target.value = ''; // Reset input
    }

    /**
     * Process selected files
     */
    function processFiles(files) {
        if (state.isUploading || state.isInstalling) {
            return;
        }

        const validFiles = [];
        const errors = [];

        // Check max files limit
        const totalFiles = state.files.length + files.length;
        if (totalFiles > bpiData.maxFiles) {
            alert(bpiData.i18n.tooManyFiles.replace('{max}', bpiData.maxFiles));
            return;
        }

        // Validate each file
        for (let i = 0; i < files.length; i++) {
            const file = files[i];

            // Check file type
            if (!file.name.toLowerCase().endsWith('.zip')) {
                errors.push(bpiData.i18n.invalidFile + ' (' + file.name + ')');
                continue;
            }

            // Check file size
            if (file.size > bpiData.maxFileSize) {
                errors.push(bpiData.i18n.fileTooBig.replace('{name}', file.name));
                continue;
            }

            validFiles.push(file);
        }

        // Show errors
        if (errors.length > 0) {
            alert(errors.join('\n'));
        }

        // Upload valid files
        if (validFiles.length > 0) {
            uploadFiles(validFiles);
        }
    }

    /**
     * Upload files to server
     */
    function uploadFiles(files) {
        state.isUploading = true;

        // Show upload overlay
        showUploadOverlay(files.length);

        const formData = new FormData();
        formData.append('action', 'bpi_upload_plugins');
        formData.append('nonce', bpiData.nonce);

        for (let i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }

        // Use XMLHttpRequest for upload progress
        const xhr = new XMLHttpRequest();

        // Track upload progress
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percentComplete = Math.round((e.loaded / e.total) * 100);
                updateUploadProgress(percentComplete);
            }
        });

        xhr.addEventListener('load', () => {
            state.isUploading = false;
            hideUploadOverlay();

            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    handleUploadResponse(response);
                } catch (e) {
                    alert('Upload failed: Invalid response');
                }
            } else {
                alert('Upload failed. Please try again.');
            }
        });

        xhr.addEventListener('error', () => {
            state.isUploading = false;
            hideUploadOverlay();
            alert('Upload failed. Please try again.');
        });

        xhr.open('POST', bpiData.ajaxUrl);
        xhr.send(formData);
    }

    /**
     * Show upload overlay
     */
    function showUploadOverlay(fileCount) {
        // Create overlay if not exists
        if (!elements.uploadOverlay) {
            const overlay = document.createElement('div');
            overlay.id = 'bpi-upload-overlay';
            overlay.className = 'bpi-upload-overlay';
            overlay.innerHTML = `
                <div class="bpi-upload-overlay-content">
                    <div class="bpi-upload-spinner">
                        <span class="dashicons dashicons-update-alt bpi-spin"></span>
                    </div>
                    <div class="bpi-upload-text">
                        <span id="bpi-upload-status">${bpiData.i18n.uploading} <span id="bpi-upload-count">${fileCount}</span> ${bpiData.i18n.files}</span>
                    </div>
                    <div class="bpi-upload-progress-bar">
                        <div class="bpi-upload-progress-fill" id="bpi-upload-progress-fill"></div>
                    </div>
                    <div class="bpi-upload-percent" id="bpi-upload-percent">0%</div>
                </div>
            `;
            elements.uploadArea.appendChild(overlay);

            // Update elements reference
            elements.uploadOverlay = overlay;
            elements.uploadProgress = document.getElementById('bpi-upload-progress-fill');
        } else {
            elements.uploadOverlay.style.display = 'flex';
            document.getElementById('bpi-upload-count').textContent = fileCount;
            elements.uploadProgress.style.width = '0%';
            document.getElementById('bpi-upload-percent').textContent = '0%';
        }

        elements.uploadArea.classList.add('bpi-uploading');
    }

    /**
     * Update upload progress
     */
    function updateUploadProgress(percent) {
        if (elements.uploadProgress) {
            elements.uploadProgress.style.width = percent + '%';
        }
        const percentEl = document.getElementById('bpi-upload-percent');
        if (percentEl) {
            percentEl.textContent = percent + '%';
        }
    }

    /**
     * Hide upload overlay
     */
    function hideUploadOverlay() {
        if (elements.uploadOverlay) {
            elements.uploadOverlay.style.display = 'none';
        }
        elements.uploadArea.classList.remove('bpi-uploading');
    }

    /**
     * Handle upload response
     */
    function handleUploadResponse(response) {
        if (response.success) {
            const data = response.data;

            // Add successfully uploaded files
            data.files.forEach(file => {
                state.files.push({
                    filename: file.filename,
                    originalName: file.original_name,
                    pluginName: file.plugin_name || file.original_name.replace('.zip', ''),
                    size: file.size,
                    sizeFormatted: file.size_formatted,
                    status: 'waiting'
                });
            });

            // Show errors
            if (data.errors && data.errors.length > 0) {
                const errorMessages = data.errors.map(e => e.message).join('\n');
                alert(errorMessages);
            }

            updateFileList();
        } else {
            alert(response.data.message || 'Upload failed');
        }
    }

    /**
     * Update file list display
     */
    function updateFileList() {
        const count = state.files.length;
        elements.fileCount.textContent = '(' + count + ')';

        if (count === 0) {
            elements.emptyMessage.style.display = 'block';
            elements.installBtn.disabled = true;
            return;
        }

        elements.emptyMessage.style.display = 'none';
        elements.installBtn.disabled = state.isInstalling;

        // Build file list HTML
        let html = '';
        state.files.forEach((file, index) => {
            const statusClass = 'bpi-file-item--' + file.status;
            const statusLabel = bpiData.i18n[file.status] || file.status;

            html += `
                <div class="bpi-file-item ${statusClass}" data-index="${index}">
                    <div class="bpi-file-info">
                        <span class="dashicons dashicons-admin-plugins bpi-file-icon"></span>
                        <div class="bpi-file-details">
                            <span class="bpi-file-name">${escapeHtml(file.pluginName)}</span>
                            <span class="bpi-file-meta">${escapeHtml(file.sizeFormatted)} • ${escapeHtml(file.filename)}</span>
                        </div>
                    </div>
                    <div class="bpi-file-status">
                        ${file.status !== 'waiting' ? `<span class="bpi-status-badge bpi-status-badge--${file.status}">${statusLabel}</span>` : ''}
                        ${file.status === 'waiting' && !state.isInstalling ? `<button type="button" class="bpi-remove-btn" onclick="window.BPI.removeFile(${index})">${bpiData.i18n.removeFile}</button>` : ''}
                    </div>
                </div>
            `;
        });

        elements.fileList.innerHTML = html;
    }

    /**
     * Remove file from queue
     */
    function removeFile(index) {
        if (state.isInstalling) {
            return;
        }

        state.files.splice(index, 1);
        updateFileList();
    }

    /**
     * Clear entire queue
     */
    function clearQueue() {
        if (state.isInstalling) {
            return;
        }

        state.files = [];
        updateFileList();
        elements.logContainer.style.display = 'none';
    }

    /**
     * Start installation process
     */
    function startInstallation() {
        if (state.files.length === 0) {
            alert(bpiData.i18n.noFiles);
            return;
        }

        if (state.isInstalling) {
            return;
        }

        state.isInstalling = true;
        state.currentIndex = 0;
        state.autoActivate = elements.autoActivateCheckbox.checked;

        // Update UI
        elements.installBtn.disabled = true;
        elements.installBtn.querySelector('.bpi-btn-text').textContent = bpiData.i18n.installingPlugins;
        elements.installBtn.querySelector('.bpi-spinner').style.display = 'inline-block';
        elements.clearBtn.disabled = true;
        elements.logContainer.style.display = 'block';
        elements.logList.innerHTML = '';
        elements.summary.style.display = 'none';
        elements.completeActions.style.display = 'none';

        // Reset progress
        updateProgress(0);

        // Start processing queue
        processQueue();
    }

    /**
     * Process installation queue
     */
    function processQueue() {
        if (state.currentIndex >= state.files.length) {
            finishInstallation();
            return;
        }

        const file = state.files[state.currentIndex];

        // Update status
        file.status = 'installing';
        updateFileList();

        // Add log entry
        addLogEntry(file, 'installing');

        // Install plugin via AJAX
        const formData = new FormData();
        formData.append('action', 'bpi_install_next_plugin');
        formData.append('nonce', bpiData.nonce);
        formData.append('filename', file.filename);
        formData.append('auto_activate', state.autoActivate ? 'true' : 'false');

        fetch(bpiData.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                const data = response.data;
                file.status = data.status;
                file.message = data.message;

                // Update log entry
                updateLogEntry(file, data.status, data.message);
            } else {
                file.status = 'error';
                file.message = response.data?.message || 'Installation failed';

                // Update log entry
                updateLogEntry(file, 'error', file.message);
            }

            updateFileList();
            updateProgress((state.currentIndex + 1) / state.files.length * 100);

            state.currentIndex++;
            processQueue();
        })
        .catch(error => {
            console.error('Install error:', error);
            file.status = 'error';
            file.message = 'Installation failed due to a network error';

            updateLogEntry(file, 'error', file.message);
            updateFileList();
            updateProgress((state.currentIndex + 1) / state.files.length * 100);

            state.currentIndex++;
            processQueue();
        });
    }

    /**
     * Add log entry
     */
    function addLogEntry(file, status) {
        const statusLabel = bpiData.i18n[status] || status;
        const html = `
            <div class="bpi-log-entry bpi-log-entry--${status}" data-filename="${escapeHtml(file.filename)}">
                <div class="bpi-log-status">
                    <span class="bpi-log-spinner dashicons dashicons-update"></span>
                </div>
                <div class="bpi-log-content">
                    <span class="bpi-log-name">${escapeHtml(file.pluginName)}</span>
                    <span class="bpi-log-message"></span>
                </div>
            </div>
        `;
        elements.logList.innerHTML += html;
        scrollToBottom();
    }

    /**
     * Update log entry
     */
    function updateLogEntry(file, status, message) {
        const entry = elements.logList.querySelector(`[data-filename="${file.filename}"]`);
        if (!entry) return;

        entry.className = 'bpi-log-entry bpi-log-entry--' + status;

        const spinner = entry.querySelector('.bpi-log-spinner');
        const statusLabel = bpiData.i18n[status] || status;

        if (status === 'installed') {
            spinner.className = 'bpi-log-icon dashicons dashicons-yes-alt';
        } else if (status === 'activated') {
            spinner.className = 'bpi-log-icon dashicons dashicons-yes';
        } else if (status === 'error') {
            spinner.className = 'bpi-log-icon dashicons dashicons-warning';
        }

        const messageEl = entry.querySelector('.bpi-log-message');
        messageEl.textContent = message || '';

        scrollToBottom();
    }

    /**
     * Update progress bar
     */
    function updateProgress(percent) {
        elements.progressFill.style.width = percent + '%';
        elements.progressText.textContent = Math.round(percent) + '%';
    }

    /**
     * Finish installation
     */
    function finishInstallation() {
        state.isInstalling = false;

        // Calculate summary
        const summary = {
            total: state.files.length,
            installed: state.files.filter(f => f.status === 'installed').length,
            updated: state.files.filter(f => f.status === 'updated').length,
            activated: state.files.filter(f => f.status === 'activated').length,
            errors: state.files.filter(f => f.status === 'error').length
        };

        // Show summary
        let summaryHtml = '<strong>' + bpiData.i18n.installComplete + '</strong><br>';
        summaryHtml += summary.total + ' plugins processed: ';
        const parts = [];
        if (summary.activated > 0) parts.push(summary.activated + ' activated');
        if (summary.updated > 0) parts.push(summary.updated + ' updated');
        if (summary.installed > 0) parts.push(summary.installed + ' installed');
        if (summary.errors > 0) parts.push(summary.errors + ' failed');
        summaryHtml += parts.join(', ');

        elements.summary.innerHTML = summaryHtml;
        elements.summary.style.display = 'block';
        elements.completeActions.style.display = 'block';

        // Reset buttons
        elements.installBtn.disabled = false;
        elements.installBtn.querySelector('.bpi-btn-text').textContent = bpiData.i18n.installPlugins;
        elements.installBtn.querySelector('.bpi-spinner').style.display = 'none';
        elements.clearBtn.disabled = false;

        // Update button text for new installation
        elements.installBtn.querySelector('.bpi-btn-text').textContent = bpiData.i18n.startNew;
    }

    /**
     * Reset interface for new installation
     */
    function resetInterface() {
        state.files = [];
        state.queue = [];
        state.currentIndex = 0;

        updateFileList();
        elements.logContainer.style.display = 'none';
        elements.installBtn.querySelector('.bpi-btn-text').textContent = bpiData.i18n.installPlugins;
    }

    /**
     * Scroll log to bottom
     */
    function scrollToBottom() {
        elements.logList.scrollTop = elements.logList.scrollHeight;
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Expose removeFile globally for onclick handlers
    window.BPI = {
        removeFile: removeFile
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
