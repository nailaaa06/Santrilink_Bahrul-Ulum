// ═══════════════════════════════════════════════
// SantriLink - Main JavaScript (Shared)
// ═══════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', function() {

    const profileToggle = document.getElementById('profileToggle');
    const profileDropdown = document.getElementById('profileDropdown');
    const notifToggle = document.getElementById('notifToggle');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifBadge = document.getElementById('notifBadge');
    let notifMarkedRead = false;

    function markNotificationsAsRead() {
        if (notifBadge) {
            notifBadge.style.display = 'none';
        }
        if (!notifMarkedRead) {
            notifMarkedRead = true;
            fetch('../includes/mark_notif_read.php', {
                method: 'POST',
                credentials: 'same-origin'
            }).catch(function() {});
        }
    }

    // ─── Profile Dropdown ───────────────────────
    if (profileToggle && profileDropdown) {
        profileToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            const isVisible = profileDropdown.style.display === 'block';
            if (notifDropdown) notifDropdown.style.display = 'none';
            profileDropdown.style.display = isVisible ? 'none' : 'block';
        });
    }

    // ─── Notif Dropdown & Badge Auto-Hide ───────
    if (notifToggle && notifDropdown) {
        notifToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            const isVisible = notifDropdown.style.display === 'block';
            if (profileDropdown) profileDropdown.style.display = 'none';
            notifDropdown.style.display = isVisible ? 'none' : 'block';
            markNotificationsAsRead();
        });

        notifToggle.addEventListener('mouseenter', function() {
            markNotificationsAsRead();
        });
    }

    // ─── Click outside to close dropdowns ───────
    document.addEventListener('click', function() {
        if (profileDropdown) profileDropdown.style.display = 'none';
        if (notifDropdown) notifDropdown.style.display = 'none';
    });

    // ─── Hamburger / Mobile Nav Drawer ──────────
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const mobileNavOverlay = document.getElementById('mobileNavOverlay');
    const mobileNavDrawer = document.getElementById('mobileNavDrawer');
    const mobileNavClose = document.getElementById('mobileNavClose');

    function openMobileNav() {
        if (mobileNavDrawer) mobileNavDrawer.classList.add('active');
        if (mobileNavOverlay) mobileNavOverlay.classList.add('active');
        if (hamburgerBtn) hamburgerBtn.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileNav() {
        if (mobileNavDrawer) mobileNavDrawer.classList.remove('active');
        if (mobileNavOverlay) mobileNavOverlay.classList.remove('active');
        if (hamburgerBtn) hamburgerBtn.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (hamburgerBtn) {
        hamburgerBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (mobileNavDrawer && mobileNavDrawer.classList.contains('active')) {
                closeMobileNav();
            } else {
                openMobileNav();
            }
        });
    }

    if (mobileNavOverlay) {
        mobileNavOverlay.addEventListener('click', closeMobileNav);
    }

    if (mobileNavClose) {
        mobileNavClose.addEventListener('click', closeMobileNav);
    }

});
