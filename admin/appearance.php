<?php
if (!isset($settings, $csrfToken)) { http_response_code(404); exit; }
?>
<section class="card">
    <h2>Website theme</h2>
    <p>Choose the main background colour for the homepage and booking pages. Section backgrounds and text colours adapt automatically. Photographs are unchanged.</p>
    <?php adminFormStart('save_appearance', $csrfToken); ?>
    <?php adminField('theme_background', 'Main background colour', themeColor($settings), 'color', 'Original colour: #0a1511. Select the swatch to choose a colour or enter a hex value in your browser colour picker.'); ?>
    <p><a href="../" target="_blank" rel="noopener">View website</a></p>
    <?php adminSave('Save theme colour'); ?>
</section>
