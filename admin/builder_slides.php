<?php
if (!isset($settings,$csrfToken)) { http_response_code(404); exit; }
?>
<section class="card">
    <h2>Hero photo slider</h2>
    <p class="hint">The main background is slide 1. Add up to four more photos. The arrows appear on the site when there are extra slides. A configured video plays over slide 1 only.</p>
    <?php adminFormStart('save_slides',$csrfToken); ?>
    <?php foreach (builderSlides($settings) as $i=>$slide): ?>
    <fieldset><legend>Photo <?= $i+2 ?></legend>
        <?php if ($slide['image']!==''): ?><img class="builder-slide-photo" src="../<?= adminEscape($slide['image']) ?>" width="180" alt="<?= adminEscape($slide['alt']) ?>"><?php endif; ?>
        <?php adminField('slide_image_'.$i,'Upload or replace photo','','file','JPEG, PNG or WebP. Leave empty to keep the current photo.'); ?>
        <?php adminField('slide_alt_'.$i,'Image description for accessibility',$slide['alt']); ?>
        <?php if($slide['image']!==''): ?><label class="check"><input type="checkbox" name="slide_remove_<?= $i ?>" value="1"> Remove this photo from the slider</label><?php endif; ?>
    </fieldset>
    <?php endforeach; adminSave('Publish slider'); ?>
</section>
