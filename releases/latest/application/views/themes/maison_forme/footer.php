<?php
$slug=(string)($settings->store_slug ?? '');
$content=$maison_forme_content ?? [];
$storeName=(string)($store->store_name ?? 'MartPoint');
$mfThemeContent=json_decode((string)($settings->theme_content_json??''),true);
$mfHowToOrder=is_array($mfThemeContent)?($mfThemeContent['how_to_order']??[]):[];
?>
<footer class="footer">
  <div class="footer-top">
    <div class="newsletter">
      <span class="eyebrow"><?= htmlspecialchars($content['newsletter_eyebrow'] ?? 'Letters from Maison Forme'); ?></span>
      <h2><?= htmlspecialchars($content['newsletter_heading'] ?? 'A little fashion. A fresh perspective.'); ?></h2>
      <p><?= htmlspecialchars($content['newsletter_text'] ?? 'New edits, style notes and things we think you’ll love.'); ?></p>
      <form id="newsletterForm" data-source="maison-forme" data-required-message="<?= htmlspecialchars($content['newsletter_required_message'] ?? 'Please enter your email', ENT_QUOTES); ?>" data-success-message="<?= htmlspecialchars($content['newsletter_success_message'] ?? 'Thank you for subscribing!', ENT_QUOTES); ?>" data-error-message="<?= htmlspecialchars($content['newsletter_error_message'] ?? 'Could not subscribe right now. Please try again.', ENT_QUOTES); ?>" onsubmit="return mpNewsletterSubmit(event)">
        <div class="email-row">
          <input type="email" name="email" aria-label="<?= htmlspecialchars($content['newsletter_email_label'] ?? 'Your email address', ENT_QUOTES); ?>" placeholder="<?= htmlspecialchars($content['newsletter_placeholder'] ?? 'Your email address', ENT_QUOTES); ?>" autocomplete="email" required>
          <button aria-label="<?= htmlspecialchars($content['newsletter_button'] ?? 'Join the mailing list', ENT_QUOTES); ?>" type="submit"><svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M5 19 19 5M5 5h14v14"/></svg></button>
        </div>
        <div class="form-status" id="newsletterStatus" aria-live="polite"></div>
      </form>
    </div>
    <div class="footer-links">
      <span class="eyebrow"><?= htmlspecialchars($content['footer_explore_heading'] ?? 'Explore'); ?></span>
      <a href="<?= base_url('store/' . rawurlencode($slug) . '/products'); ?>"><?= htmlspecialchars($content['footer_collection_link'] ?? 'The collection'); ?></a>
      <a href="<?= base_url('store/' . rawurlencode($slug) . '/about'); ?>"><?= htmlspecialchars($content['footer_editorial_link'] ?? 'The editorial'); ?></a>
      <a href="<?= base_url('store/' . rawurlencode($slug) . '/contact'); ?>"><?= htmlspecialchars($content['footer_contact_link'] ?? 'Contact'); ?></a>
    </div>
    <div class="footer-links">
      <span class="eyebrow"><?= htmlspecialchars($content['footer_help_heading'] ?? 'Here to help'); ?></span>
      <?php if(!empty($mfHowToOrder['enabled'])): ?><a href="<?= base_url('store/' . rawurlencode($slug) . '/how-to-order'); ?>"><?= htmlspecialchars($content['footer_how_to_order_link'] ?? 'How to order'); ?></a><?php endif; ?>
      <a href="<?= base_url('store/' . rawurlencode($slug) . '/account'); ?>"><?= htmlspecialchars($content['footer_account_link'] ?? 'Your account'); ?></a>
      <a href="<?= base_url('store/' . rawurlencode($slug) . '/cart'); ?>"><?= htmlspecialchars($content['footer_bag_link'] ?? 'Your bag'); ?></a>
      <a href="<?= base_url('store/' . rawurlencode($slug) . '/privacy'); ?>"><?= htmlspecialchars($content['footer_privacy_link'] ?? 'Privacy & terms'); ?></a>
    </div>
  </div>
  <div class="footer-wordmark" aria-hidden="true"><?= htmlspecialchars(strtoupper($storeName)); ?></div>
  <div class="footer-bottom">
    <span>© <?= date('Y'); ?> <?= htmlspecialchars(strtoupper($storeName)); ?>. <?= htmlspecialchars($content['footer_copyright'] ?? 'AN INDEPENDENT PERSPECTIVE.'); ?></span>
    <span><?= htmlspecialchars($content['footer_detail'] ?? 'FASHION · LAGOS · EVERYWHERE'); ?></span>
    <span><?= htmlspecialchars($content['footer_signature'] ?? 'DESIGNED TO BE YOURS.'); ?></span>
  </div>
</footer>
