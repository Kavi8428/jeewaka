<!-- Tailwind CSS CDN -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          primary: '#3498db',
          'primary-dark': '#2980b9',
          navy: '#1A237E',
          success: '#27ae60',
          danger: '#e74c3c',
        },
        fontFamily: { sans: ['Roboto', 'sans-serif'] },
      }
    }
  }
</script>

<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>

<!-- Custom App Styles -->
<link rel="stylesheet" href="../assets/css/app.css">
<link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700,900|Roboto+Slab:400,700" />

<!-- Page Specific Head Injections -->
<?php if (!empty($extraHead)) { echo $extraHead; } ?>
