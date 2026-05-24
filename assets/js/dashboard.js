 
 
 // Variables globales
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleSidebar = document.getElementById('toggleSidebar');
        const toggleSidebarMobile = document.getElementById('toggleSidebarMobile');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const sidebarMenu = document.getElementById('sidebarMenu');

        // Toggle Sidebar Desktop
        toggleSidebar.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            this.querySelector('i').classList.toggle('bi-arrow-left-square');
            this.querySelector('i').classList.toggle('bi-arrow-right-square');
        });

        // Toggle Sidebar Mobile
        toggleSidebarMobile.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });

        // Overlay click
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            this.classList.remove('active');
        });

        // Submenu toggle
        sidebarMenu.addEventListener('click', function(e) {
            // Buscamos el enlace más cercano que tenga el data-toggle
            const toggleLink = e.target.closest('[data-toggle="submenu"]');
    
    if (toggleLink) {
        e.preventDefault();
        const targetId = toggleLink.dataset.target;
        const targetSubmenu = document.querySelector(targetId);
        
        if (targetSubmenu) {
            // Alternar el submenú actual
            targetSubmenu.classList.toggle('show');
            
            // Cerrar otros submenus para que no se amontonen
            document.querySelectorAll('.submenu').forEach(submenu => {
                if (submenu !== targetSubmenu) {
                    submenu.classList.remove('show');
                }
            });
        }
    }
});

// Navigation
document.querySelectorAll('[data-page]').forEach(link => {
    link.addEventListener('click', function(e) {
        // Obtenemos el destino del enlace
        const href = this.getAttribute('href');

        // Solo prevenimos el comportamiento si el enlace es vacío (#)
        // o si es un disparador de submenú
        if (href === '#' || this.dataset.toggle === 'submenu') {
            e.preventDefault();
        }

        // Lógica de clases active (se mantendrá mientras no cambies de archivo)
        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
        this.classList.add('active');

        // Nota: Si cambias de página a otro .html, 
        // esta lógica de abajo solo se verá un milisegundo antes de recargar.
        const pageMap = {
            'dashboard': { title: 'Dashboard', subtitle: 'Panel de control principal' },
            'gestionar-categorias': { title: 'Gestionar Categorías', subtitle: 'Administración' },
            
        };

        const pageData = pageMap[this.dataset.page];
        if (pageData) {
            document.getElementById('pageTitle').textContent = pageData.title;
            document.getElementById('pageSubtitle').textContent = pageData.subtitle;
        }

        // Cerrar sidebar en mobile al hacer clic
        if (window.innerWidth < 992) {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        }
    });
});

        // Inicialización
        document.addEventListener('DOMContentLoaded', function() {
            // Cerrar submenus al cargar
            document.querySelectorAll('.submenu').forEach(submenu => {
                submenu.classList.remove('show');
            });
        });