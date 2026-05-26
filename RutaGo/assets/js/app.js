document.addEventListener('DOMContentLoaded', function () {
    const toggler = document.querySelector('.sidebar-toggler');
    const pageShell = document.querySelector('.page-shell');
    const confirmModal = document.getElementById('confirmModal');
    const confirmText = document.getElementById('confirmText');
    const acceptConfirm = document.getElementById('acceptConfirm');
    const cancelConfirm = document.getElementById('cancelConfirm');
    const loadingOverlay = document.getElementById('loadingOverlay');
    let pendingHref = null;

    if (toggler) {
        toggler.addEventListener('click', function () {
            pageShell.classList.toggle('sidebar-collapsed');
        });
    }

    const resetSidebar = () => {
        if (window.innerWidth > 980) {
            pageShell.classList.remove('sidebar-collapsed');
        }
    };

    window.addEventListener('resize', resetSidebar);
    resetSidebar();

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', function () {
            loadingOverlay.setAttribute('aria-hidden', 'false');
            loadingOverlay.classList.add('active');
        });
    });

    document.querySelectorAll('[data-confirm]').forEach((button) => {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            pendingHref = button.getAttribute('href');
            confirmText.textContent = button.getAttribute('data-confirm');
            confirmModal.setAttribute('aria-hidden', 'false');
            confirmModal.classList.add('active');
        });
    });

    cancelConfirm.addEventListener('click', function () {
        confirmModal.setAttribute('aria-hidden', 'true');
        confirmModal.classList.remove('active');
        pendingHref = null;
    });

    acceptConfirm.addEventListener('click', function () {
        if (pendingHref) {
            window.location.href = pendingHref;
        }
    });

    confirmModal.addEventListener('click', function (event) {
        if (event.target === confirmModal) {
            cancelConfirm.click();
        }
    });
});
