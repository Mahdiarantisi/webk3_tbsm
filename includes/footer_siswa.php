         <style>
            .logo-icon,
        .logo-icon-smk {
            display: inline-block;
            position: relative;
            top: -2px;
        }

        .logo-icon {
            height: 30px;
            vertical-align: middle;
            margin-right: 10px;
        }

        .logo-icon-smk {
            height: 35px;
            vertical-align: middle;
            margin-right: 10px;
        }
         </style>                  
                   <!-- FOOTER -->
                    <footer class="text-center mt-5 pt-4">
                        <hr class="opacity-25">
                        <small class="text-muted">
                            <img src="../assets/logo-tsm.png" alt="Logo TBSM" class="logo-icon"> 
                            K3 TBSM - Safety First, Zero Accident
                            <i class="fas fa-hard-hat ms-1"></i>
                        </small>
                    </footer>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('menuOverlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
        
        // Close sidebar when clicking overlay
        document.getElementById('menuOverlay')?.addEventListener('click', function() {
            document.getElementById('sidebar')?.classList.remove('show');
            this.classList.remove('show');
        });
        
        // Auto close sidebar on resize to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                document.getElementById('sidebar')?.classList.remove('show');
                document.getElementById('menuOverlay')?.classList.remove('show');
            }
        });
    </script>
</body>
</html>