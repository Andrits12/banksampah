<?php
$dir = 'c:/xampp4/htdocs/bank_sampah/admin/';
$files = glob($dir . '*.php');

foreach ($files as $file) {
    if (in_array(basename($file), ['fix_final.php', 'fix_tambah_penjualan.php', 'fix_non_admin.php', 'fix_ui.php', 'fix_laporan.php', 'fix.php', 'fix_all_pages.php', 'fix_final_sanitize.php'])) continue;

    $content = file_get_contents($file);
    $original = $content;
    
    // Remove duplicate JS functions (old legacy junk)
    $content = preg_replace('/<script>\s*function openSidebar\(\)[\s\S]*?<\/script>\s*(?=<\/body>)/', '', $content);
    
    $title = ucwords(str_replace('_', ' ', basename($file, '.php')));
    if (basename($file) == 'laporan.php') $title = 'Laporan';
    if (basename($file) == 'dashboard.php') $title = 'Dashboard';

    $wrapper_top = '<div class="wrapper">
        <?php include \'sidebar.php\'; ?>
        <main class="main-content">
            <div class="topbar">
                <button class="hamburger-btn" onclick="openSidebar()" id="hamburgerBtn" title="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">' . $title . '</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION[\'role\']) ?></span>
                </div>
            </div>
            <div class="page-content">';
            
    // Only replace if it still has the old layout
    if (strpos($content, '<div class="wrapper">') === false || strpos($content, '<div class="topbar">') === false) {
        // Strip out old wrappers
        $content = preg_replace('/<div class="container-fluid">\s*<div class="row">\s*<\?php include \'sidebar\.php\'; \?>\s*<main class="col-md-10 ms-sm-auto px-md-4">/s', $wrapper_top, $content);
        $content = preg_replace('/<\?php include \'sidebar\.php\'; \?>\s*<main class="col-md-10 ms-sm-auto px-md-4">/s', $wrapper_top, $content); 
        $content = str_replace('<main class="col-md-10 ms-sm-auto px-md-4">', $wrapper_top, $content);
        
        // Clean up container fluid if it's left behind (safely)
        $content = str_replace('<div class="container-fluid">', '<div class="container-fluid-removed">', $content);
    }

    // SANITIZE
    $content = preg_replace('/<style>[\s\S]*?<\/style>/s', '', $content);
    if (strpos($content, '<link rel="stylesheet" href="style.css">') === false) {
        $content = str_replace('</head>', "    <link rel=\"stylesheet\" href=\"style.css\">\n</head>", $content);
    }
    // Remove redundant header h1
    $content = preg_replace('/<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">\s*<h1 class="h2">.*?<\/h1>\s*(<div.*?<\/div>)?\s*<\/div>/is', '', $content);
    
    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "Fixed " . basename($file) . "\n";
    }
}
?>
