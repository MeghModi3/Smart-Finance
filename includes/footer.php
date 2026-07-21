</div> <!-- Close page-content-wrapper -->
</div> <!-- Close d-flex wrapper -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Sidebar Toggle Script for Mobile -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('sidebar-wrapper');
        if(toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                sidebar.classList.toggle('show-sidebar');
            });
        }
    });
</script>
</body>
</html>