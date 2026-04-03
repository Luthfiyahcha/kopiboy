            </main>
    </div>

    <!-- Core Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Sidebar Toggle Script -->
    <script>
        // Sidebar toggle functionality
        const sidebar = document.getElementById('modernSidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        // Load saved sidebar state
        const sidebarState = localStorage.getItem('sidebarState') || 'expanded';
        if (sidebarState === 'collapsed') {
            sidebar.classList.remove('expanded');
            sidebar.classList.add('collapsed');
            mainContent.classList.remove('sidebar-expanded');
            mainContent.classList.add('sidebar-collapsed');
        }
        
        // Desktop toggle
        sidebarToggle?.addEventListener('click', function() {
            const isExpanded = sidebar.classList.contains('expanded');
            
            if (isExpanded) {
                sidebar.classList.remove('expanded');
                sidebar.classList.add('collapsed');
                mainContent.classList.remove('sidebar-expanded');
                mainContent.classList.add('sidebar-collapsed');
                localStorage.setItem('sidebarState', 'collapsed');
            } else {
                sidebar.classList.remove('collapsed');
                sidebar.classList.add('expanded');
                mainContent.classList.remove('sidebar-collapsed');
                mainContent.classList.add('sidebar-expanded');
                localStorage.setItem('sidebarState', 'expanded');
            }
        });
        
        // Mobile toggle
        mobileSidebarToggle?.addEventListener('click', function() {
            sidebar.classList.remove('hidden');
            sidebar.classList.add('flex');
            setTimeout(() => {
                sidebar.classList.add('mobile-open');
                sidebarOverlay.classList.add('active');
            }, 10);
        });
        
        // Close mobile sidebar
        function closeSidebarHandler() {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('active');
            setTimeout(() => {
                sidebar.classList.add('hidden');
                sidebar.classList.remove('flex');
            }, 400);
        }

        sidebarOverlay?.addEventListener('click', closeSidebarHandler);
        
        // Premium UI close button
        const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
        sidebarCloseBtn?.addEventListener('click', closeSidebarHandler);
        
        // Logout confirmation
        document.querySelectorAll('a[href*="logout.php"], .btn-logout').forEach(function(logoutBtn) {
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Create custom confirmation dialog
                const confirmDialog = document.createElement('div');
                confirmDialog.style.cssText = `
                    position: fixed;
                    inset: 0;
                    background: rgba(45, 45, 45, 0.5);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9999;
                    animation: fadeIn 0.2s ease;
                `;
                
                confirmDialog.innerHTML = `
                    <div style="
                        background: #FFFEF9;
                        border-radius: 16px;
                        padding: 2rem;
                        max-width: 400px;
                        width: 90%;
                        box-shadow: 0 20px 60px rgba(45, 45, 45, 0.3);
                        animation: slideUp 0.3s ease;
                    ">
                        <div style="text-align: center; margin-bottom: 1.5rem;">
                            <div style="
                                width: 64px;
                                height: 64px;
                                background: linear-gradient(135deg, #E8B44A, #F4C96B);
                                border-radius: 50%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 0 auto 1rem;
                            ">
                                <svg width="32" height="32" fill="none" stroke="white" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                            </div>
                            <h3 style="
                                font-size: 1.5rem;
                                font-weight: 700;
                                color: #2D2D2D;
                                margin-bottom: 0.5rem;
                            ">Konfirmasi Logout</h3>
                            <p style="
                                color: #6B6B6B;
                                font-size: 0.9375rem;
                            ">Apakah Anda yakin ingin keluar dari sistem?</p>
                        </div>
                        <div style="
                            display: flex;
                            gap: 0.75rem;
                            margin-top: 1.5rem;
                        ">
                            <button id="cancelLogout" style="
                                flex: 1;
                                padding: 0.875rem;
                                border: 2px solid #E8B44A;
                                background: transparent;
                                color: #2D2D2D;
                                border-radius: 12px;
                                font-weight: 600;
                                font-size: 0.9375rem;
                                cursor: pointer;
                                transition: all 0.2s ease;
                            " onmouseover="this.style.background='rgba(232, 180, 74, 0.1)'" onmouseout="this.style.background='transparent'">
                                Batal
                            </button>
                            <button id="confirmLogout" style="
                                flex: 1;
                                padding: 0.875rem;
                                border: none;
                                background: linear-gradient(135deg, #E8B44A, #F4C96B);
                                color: white;
                                border-radius: 12px;
                                font-weight: 600;
                                font-size: 0.9375rem;
                                cursor: pointer;
                                transition: all 0.2s ease;
                                box-shadow: 0 4px 12px rgba(232, 180, 74, 0.3);
                            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(232, 180, 74, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(232, 180, 74, 0.3)'">
                                Ya, Logout
                            </button>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(confirmDialog);
                
                // Add animations
                const style = document.createElement('style');
                style.textContent = `
                    @keyframes fadeIn {
                        from { opacity: 0; }
                        to { opacity: 1; }
                    }
                    @keyframes slideUp {
                        from { transform: translateY(20px); opacity: 0; }
                        to { transform: translateY(0); opacity: 1; }
                    }
                `;
                document.head.appendChild(style);
                
                // Cancel button
                document.getElementById('cancelLogout').addEventListener('click', function() {
                    confirmDialog.style.animation = 'fadeOut 0.2s ease';
                    setTimeout(() => {
                        document.body.removeChild(confirmDialog);
                        document.head.removeChild(style);
                    }, 200);
                });
                
                // Confirm button
                document.getElementById('confirmLogout').addEventListener('click', function() {
                    window.location.href = logoutBtn.href || '<?= APP_URL ?>/logout.php';
                });
                
                // Close on overlay click
                confirmDialog.addEventListener('click', function(e) {
                    if (e.target === confirmDialog) {
                        confirmDialog.style.animation = 'fadeOut 0.2s ease';
                        setTimeout(() => {
                            document.body.removeChild(confirmDialog);
                            document.head.removeChild(style);
                        }, 200);
                    }
                });
            });
        });
        
        // Auto hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('[role="alert"]');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.style.display = 'none', 500);
            });
        }, 5000);

        // Wrap tables with table-responsive class
        document.querySelectorAll('.modern-table').forEach(function(table) {
            if (!table.parentElement.classList.contains('table-responsive')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'table-responsive';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            }
        });
    </script>
</body>
</html>
