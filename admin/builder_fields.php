<?php
if (!isset($settings,$csrfToken)) { http_response_code(404); exit; }
?>
<section class="card">
    <h2>Compare halls page</h2>
    <p class="hint">Package prices come from Booking Details. Edit headings, descriptions and labels here.</p>
    <?php adminFormStart('save_comparison',$csrfToken);
    $content=builderComparison($settings);
    foreach(builderComparisonDefaults() as $key=>$default) adminField($key,ucwords(str_replace('_',' ',$key)),$content[$key],in_array($key,['description','intro','mini_fit','open_fit','budget_copy','photos_copy'],true)?'textarea':'text',$key==='intro'?'Use {venue} for the venue name. The saved address follows this text.':'');
    adminSave('Publish comparison changes'); ?>
</section>
