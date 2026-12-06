/**
 * ScholarLocal Frontend Interactions
 * Handles real PDF.js rendering + fallback preview, filter auto-submit,
 * admin confirmation prompts, and anti-scraping deterrents.
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Auto-submit filter checkboxes and sort dropdown on browse.php
  const filterForm = document.getElementById('browseFilterForm');
  if (filterForm) {
    filterForm.querySelectorAll('input[type="checkbox"], select').forEach((el) => {
      el.addEventListener('change', () => filterForm.submit());
    });
  }

  // 2. Confirmation prompts for destructive forms (e.g. Delete Study in admin)
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // 3. Protected PDF Viewer (real PDF.js rendering when authenticated, graceful fallback otherwise)
  const pdfViewer = document.getElementById('protectedPdfViewer');
  const pdfCanvas = document.getElementById('pdfRenderCanvas');
  const pdfPage = document.getElementById('pdfPagePreview');
  const zoomLabel = document.getElementById('pdfZoomLabel');
  const pageLabel = document.getElementById('pdfPageLabel');
  const pageNumFooter = document.getElementById('pdfPageFooter');
  const btnZoomIn = document.getElementById('btnZoomIn');
  const btnZoomOut = document.getElementById('btnZoomOut');
  const btnPrevPage = document.getElementById('btnPrevPage');
  const btnNextPage = document.getElementById('btnNextPage');

  let zoom = 100;
  let currentPage = 1;
  let totalPages = 1;
  let pdfDoc = null;
  let isRendering = false;
  let pendingPage = null;

  const updateToolbar = () => {
    if (zoomLabel) zoomLabel.textContent = `${zoom}%`;
    if (pageLabel) pageLabel.textContent = `${currentPage} / ${totalPages}`;
    if (pageNumFooter) pageNumFooter.textContent = String(currentPage);
    if (btnPrevPage) btnPrevPage.disabled = !pdfDoc || currentPage <= 1;
    if (btnNextPage) btnNextPage.disabled = !pdfDoc || currentPage >= totalPages;
  };

  const renderPdfPage = (num) => {
    if (!pdfDoc || !pdfCanvas) return;
    isRendering = true;
    pdfDoc.getPage(num).then((page) => {
      const scale = (zoom / 100) * 1.25;
      const viewport = page.getViewport({ scale });
      const ctx = pdfCanvas.getContext('2d');
      pdfCanvas.height = viewport.height;
      pdfCanvas.width = viewport.width;

      const renderTask = page.render({ canvasContext: ctx, viewport });
      return renderTask.promise;
    }).then(() => {
      isRendering = false;
      updateToolbar();
      if (pendingPage !== null) {
        const next = pendingPage;
        pendingPage = null;
        renderPdfPage(next);
      }
    }).catch(() => {
      isRendering = false;
    });
  };

  const queueRenderPage = (num) => {
    if (isRendering) {
      pendingPage = num;
    } else {
      renderPdfPage(num);
    }
  };

  const applyFallbackZoom = () => {
    if (pdfPage) {
      pdfPage.style.transform = `scale(${zoom / 100})`;
    }
    updateToolbar();
  };

  if (pdfViewer) {
    // Anti-scraping / right-click deterrent inside protected PDF viewer
    pdfViewer.addEventListener('contextmenu', (e) => e.preventDefault());

    const pdfUrl = pdfViewer.getAttribute('data-pdf-url') || '';
    if (pdfUrl && pdfCanvas && typeof window.pdfjsLib !== 'undefined') {
      window.pdfjsLib.GlobalWorkerOptions.workerSrc =
        'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';

      window.pdfjsLib.getDocument({ url: pdfUrl, withCredentials: true }).promise
        .then((doc) => {
          pdfDoc = doc;
          totalPages = doc.numPages || 1;
          currentPage = 1;
          if (pdfPage) pdfPage.hidden = true;
          pdfCanvas.hidden = false;
          updateToolbar();
          renderPdfPage(currentPage);
        })
        .catch(() => {
          // Keep cover-page fallback visible if PDF fails to load
          updateToolbar();
        });
    } else {
      updateToolbar();
    }

    btnZoomIn?.addEventListener('click', () => {
      zoom = Math.min(200, zoom + 25);
      if (pdfDoc) {
        queueRenderPage(currentPage);
      } else {
        applyFallbackZoom();
      }
    });

    btnZoomOut?.addEventListener('click', () => {
      zoom = Math.max(50, zoom - 25);
      if (pdfDoc) {
        queueRenderPage(currentPage);
      } else {
        applyFallbackZoom();
      }
    });

    btnPrevPage?.addEventListener('click', () => {
      if (!pdfDoc || currentPage <= 1) return;
      currentPage -= 1;
      queueRenderPage(currentPage);
    });

    btnNextPage?.addEventListener('click', () => {
      if (!pdfDoc || currentPage >= totalPages) return;
      currentPage += 1;
      queueRenderPage(currentPage);
    });
  }
});