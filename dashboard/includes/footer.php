<!-- Initialize Lucide Icons -->
<script>
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  // Sidebar Toggle Logic
  document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidenav-main');
    const mainContent = document.getElementById('main-content');
    const toggleBtn = document.getElementById('toggleSidebarMobile');
    const closeBtn = document.getElementById('close-sidebar');

    // Determine initial state: on xl screens sidebar starts visible
    let sidebarOpen = window.innerWidth >= 1280;

    function setSidebar(open) {
      sidebarOpen = open;
      if (open) {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0', 'xl:translate-x-0');
        if (mainContent) {
          mainContent.classList.add('xl:ml-64');
          mainContent.style.marginLeft = window.innerWidth >= 1280 ? '256px' : '0';
        }
      } else {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0', 'xl:translate-x-0');
        if (mainContent) {
          mainContent.classList.remove('xl:ml-64');
          mainContent.style.marginLeft = '0';
        }
      }
    }

    // Set correct initial state
    setSidebar(sidebarOpen);

    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', () => setSidebar(!sidebarOpen));
    }

    if (closeBtn && sidebar) {
      closeBtn.addEventListener('click', () => setSidebar(false));
    }


    // Accordion Logic
    const accordionButtons = document.querySelectorAll('[data-collapse-toggle]');
    accordionButtons.forEach(button => {
      button.addEventListener('click', () => {
        const targetId = button.getAttribute('data-collapse-toggle');
        const targetElement = document.getElementById(targetId);
        if (targetElement) {
          targetElement.classList.toggle('hidden');
          const icon = button.querySelector('[data-lucide="chevron-down"]');
          if (icon) {
            icon.classList.toggle('rotate-180');
          }
        }
      });
    });
  });
</script>
</body>
</html>
