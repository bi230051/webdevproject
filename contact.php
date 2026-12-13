<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/site-layout.php';

$errors = [];
$successMessage = '';

$name = '';
$email = '';
$subject = '';
$message = '';

$allowedSubjects = ['Orders', 'Wholesale', 'Café enquiry', 'Other'];

if (is_post()) {
    check_csrf();

    $name    = trim(post('name'));
    $email   = trim(post('email'));
    $subject = trim(post('subject'));
    $message = trim(post('message'));

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your full name (up to 100 characters).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($subject, $allowedSubjects, true)) {
        $errors[] = 'Please select a subject.';
    }
    if ($message === '' || mb_strlen($message) > 3000) {
        $errors[] = 'Please enter your message (up to 3,000 characters).';
    }

    if (empty($errors)) {
        $storedMessage = "[Subject: {$subject}]\n\n{$message}";

        $stmt = db()->prepare(
            'INSERT INTO contact_messages (name, email, message) VALUES (:name, :email, :message)'
        );
        $stmt->execute([
            ':name'    => $name,
            ':email'   => $email,
            ':message' => $storedMessage,
        ]);

        $successMessage = 'Thank you! Your message has been submitted. We usually reply within 1–2 business days.';
        $name = $email = $subject = $message = '';
    }
}

page_start('Locations & Contact', '');
?>
<style>
 .contact-page {
    max-width: 1160px;
    margin: 0 auto;
    padding: 1.5rem 1.5rem 3.5rem;
    box-sizing: border-box;
  }
  .contact-header {
    margin-bottom: 2rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid #dfd3c3;
  }
  .contact-breadcrumb {
    font-size: 0.85rem;
    color: #6b5647;
    margin-bottom: 0.6rem;
  }
  .contact-breadcrumb a {
    color: #4f2b1d;
    text-decoration: none;
    font-weight: 500;
  }
  .contact-breadcrumb a:hover {
    text-decoration: underline;
  }
  .contact-title {
    margin: 0 0 0.45rem;
    font-family: Georgia, serif;
    font-size: 2rem;
    font-weight: 600;
    color: #2b211b;
    letter-spacing: -0.01em;
  }
  .contact-lead {
    margin: 0;
    font-size: 1rem;
    color: #554236;
    max-width: 44rem;
    line-height: 1.55;
  }
  .contact-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
    gap: 2rem;
    align-items: start;
  }
  .contact-card {
    background: #fffdf9;
    border: 1px solid #dfd3c3;
    border-radius: 10px;
    padding: 1.75rem;
    box-shadow: 0 6px 20px rgba(43, 33, 27, 0.04);
  }
  .contact-card-head {
    margin-bottom: 1.35rem;
    padding-bottom: 0.85rem;
    border-bottom: 1px solid #efe7da;
  }
  .contact-card-head h2 {
    margin: 0 0 0.25rem;
    font-family: Georgia, serif;
    font-size: 1.35rem;
    color: #2b211b;
  }
  .contact-card-sub {
    margin: 0;
    font-size: 0.88rem;
    color: #6b5647;
  }
  .notice {
    padding: 0.9rem 1rem;
    margin-bottom: 1.25rem;
    border-radius: 8px;
    font-size: 0.9rem;
    line-height: 1.45;
  }
  .notice-success {
    background: #edf6f0;
    border: 1px solid #5c9674;
    color: #1c472e;
  }
  .notice-error {
    background: #fdf2f1;
    border: 1px solid #c4544e;
    color: #8f1d18;
  }
  .notice-error ul {
    margin: 0;
    padding-left: 1.2rem;
  }
  .contact-form {
    display: grid;
    gap: 1.15rem;
  }
  .contact-field {
    display: grid;
    gap: 0.4rem;
  }
  .contact-field label {
    font-size: 0.86rem;
    font-weight: 600;
    color: #2b211b;
  }
  .contact-field input,
  .contact-field select,
  .contact-field textarea {
    box-sizing: border-box;
    width: 100%;
    font: inherit;
    font-size: 0.94rem;
    padding: 0.7rem 0.85rem;
    color: #2b211b;
    background: #ffffff;
    border: 1px solid #cbb9a5;
    border-radius: 6px;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
  }
  .contact-field input::placeholder,
  .contact-field textarea::placeholder {
    color: #9b8879;
  }
  .contact-field input:focus,
  .contact-field select:focus,
  .contact-field textarea:focus {
    outline: none;
    border-color: #4f2b1d;
    box-shadow: 0 0 0 3px rgba(79, 43, 29, 0.12);
  }
  .contact-field textarea {
    min-height: 7.25rem;
    resize: vertical;
  }
  .contact-hint {
    font-size: 0.8rem;
    color: #6b5647;
  }
  .contact-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.9rem;
    margin-top: 0.25rem;
  }
  .btn-espresso {
    background: #4f2b1d;
    color: #ffffff;
    border: 1px solid #4f2b1d;
    padding: 0.75rem 1.6rem;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
    border-radius: 6px;
    transition: background-color 0.18s ease, transform 0.12s ease;
  }
  .btn-espresso:hover {
    background: #381d12;
  }
  .btn-espresso:active {
    transform: translateY(1px);
  }
  .contact-note {
    margin: 0;
    font-size: 0.82rem;
    color: #6b5647;
    line-height: 1.45;
  }
  .contact-footer-notes {
    display: grid;
    gap: 0.2rem;
    padding-top: 0.25rem;
  }
  .cafe-locations {
    display: grid;
    gap: 0.9rem;
    margin-bottom: 1.35rem;
  }
  .cafe-item {
    background: #f8f3ea;
    border: 1px solid #e7dccb;
    border-radius: 8px;
    padding: 0.9rem 1rem;
  }
  .cafe-item h3 {
    margin: 0 0 0.25rem;
    font-family: Georgia, serif;
    font-size: 1rem;
    color: #2b211b;
  }
  .cafe-item p {
    margin: 0;
    font-size: 0.9rem;
    color: #554236;
    line-height: 1.45;
  }
  .hours-box {
    margin-bottom: 1.25rem;
  }
  .hours-box h3 {
    margin: 0 0 0.6rem;
    font-family: Georgia, serif;
    font-size: 1rem;
    color: #2b211b;
  }
  .hours-table {
    width: 100%;
    border-collapse: collapse;
    background: #ffffff;
    border: 1px solid #dfd3c3;
    border-radius: 8px;
    overflow: hidden;
    font-size: 0.88rem;
  }
  .hours-table td {
    padding: 0.6rem 0.85rem;
    border-bottom: 1px solid #efe7da;
    color: #3d2e24;
  }
  .hours-table tr:last-child td {
    border-bottom: none;
  }
  .hours-table tr:nth-child(odd) td {
    background: #faf6ef;
  }
  .hours-table td:last-child {
    text-align: right;
    font-weight: 600;
    color: #4f2b1d;
  }
  .direct-info {
    display: grid;
    gap: 0.55rem;
    margin-bottom: 1.25rem;
    padding: 0.85rem 1rem;
    background: #f8f3ea;
    border-radius: 8px;
    font-size: 0.9rem;
  }
  .direct-row {
    display: grid;
    grid-template-columns: 4.5rem 1fr;
    gap: 0.5rem;
    align-items: center;
  }
  .direct-row strong {
    color: #2b211b;
  }
  .direct-row span {
    color: #554236;
  }
  .map-embed-wrap {
    border: 1px solid #d5c5b0;
    border-radius: 8px;
    overflow: hidden;
    background: #efe7da;
    margin-bottom: 1rem;
  }
  .map-embed-wrap iframe {
    display: block;
    width: 100%;
    height: 190px;
    border: 0;
  }
  .btn-outline-coffee {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background: #ffffff;
    color: #4f2b1d;
    border: 1px solid #806653;
    padding: 0.65rem 1.25rem;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    border-radius: 6px;
    transition: background-color 0.18s ease, color 0.18s ease;
  }
  .btn-outline-coffee:hover {
    background: #4f2b1d;
    color: #ffffff;
    border-color: #4f2b1d;
  }
@media (max-width: 860px) {
    .contact-page {
      padding: 1rem 1rem 2.5rem;
    }
    .contact-grid {
      grid-template-columns: 1fr;
      gap: 1.5rem;
    }
    .contact-card {
      padding: 1.35rem;
    }
  }
</style>

<div class="contact-page">
  <header class="contact-header">
    <nav class="contact-breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a> / Locations &amp; Contact
    </nav>
    <h1 class="contact-title">Locations &amp; Contact</h1>
    <p class="contact-lead">Send us a message with questions about coffee, orders, or café details.</p>
  </header>

  <div class="contact-grid">
    <section class="contact-card" aria-labelledby="send-message-heading">
      <div class="contact-card-head">
        <h2 id="send-message-heading">Send us a message</h2>
        <p class="contact-card-sub">Questions about beans, orders, or table bookings? Drop a note below.</p>
      </div>

      <?php if ($successMessage !== ''): ?>
        <div class="notice notice-success" role="status">
          <?= h($successMessage) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="notice notice-error" role="alert">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= h($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="contact.php" class="contact-form">
        <?= csrf_field() ?>

        <div class="contact-field">
          <label for="name">Name *</label>
          <input
            type="text"
            id="name"
            name="name"
            placeholder="Your full name"
            value="<?= h($name) ?>"
            maxlength="100"
            required
          >
        </div>

        <div class="contact-field">
          <label for="email">Email *</label>
          <input
            type="email"
            id="email"
            name="email"
            placeholder="you@example.com"
            value="<?= h($email) ?>"
            maxlength="254"
            required
          >
        </div>

        <div class="contact-field">
          <label for="subject">Subject *</label>
          <select id="subject" name="subject" required>
            <option value="">Select a subject</option>
            <?php foreach ($allowedSubjects as $option): ?>
              <option value="<?= h($option) ?>" <?= $subject === $option ? 'selected' : '' ?>>
                <?= h($option) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="contact-hint">Topics: Orders &middot; Wholesale &middot; Café enquiry &middot; Other</span>
        </div>

        <div class="contact-field">
          <label for="message">Message *</label>
          <textarea
            id="message"
            name="message"
            placeholder="How can we help?"
            maxlength="3000"
            required
          ><?= h($message) ?></textarea>
        </div>

        <div class="contact-actions">
          <button type="submit" class="btn-espresso">Submit message</button>
        </div>

        <div class="contact-footer-notes">
          <p class="contact-note">We usually reply within 1–2 business days.</p>
          <p class="contact-note">* Required fields</p>
        </div>
      </form>
    </section>

    <aside class="contact-card" aria-labelledby="local-cafe-heading">
      <div class="contact-card-head">
        <h2 id="local-cafe-heading">Find your local café</h2>
        <p class="contact-card-sub">Confirmed café locations and hours will appear here when available.</p>
      </div>

      <div class="cafe-locations">
        <div class="cafe-item">
          <h3>Central café</h3>
          <p>Location details to be confirmed.</p>
        </div>

        <div class="cafe-item">
          <h3>Roastery &amp; coffee bar</h3>
          <p>Location details to be confirmed.</p>
        </div>
      </div>

      <div class="hours-box">
        <h3>Opening hours</h3>
        <table class="hours-table">
          <tbody>
            <tr>
              <td>Monday – Friday</td>
              <td>To be confirmed</td>
            </tr>
            <tr>
              <td>Saturday – Sunday</td>
              <td>To be confirmed</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="direct-info">
        <div class="direct-row">
          <strong>Phone</strong>
          <span>Please use the contact form.</span>
        </div>
        <div class="direct-row">
          <strong>Email</strong>
          <span>Contact details to be confirmed.</span>
        </div>
      </div>

      <div class="map-embed-wrap">
        <p class="contact-note">Map details will be added when the café locations are confirmed.</p>
      </div>

      <a
        href="#send-message-heading"
        class="btn-outline-coffee"
      >Contact us &#8599;</a>

      <p class="contact-note" style="margin-top: 0.85rem;">Café information is pending confirmation.</p>
    </aside>
  </div>
</div>

<footer class="sf-footer">
    <div class="sf-wrap">
        <div class="sf-footer-grid">
            <div>
                <p class="sf-footer-brand">COFFEE / CO.</p>
                <p class="sf-footer-copy">Good coffee. Everyday rituals.</p>
            </div>

            <div>
                <h3 class="sf-footer-heading">Quick links</h3>
                <ul class="sf-footer-list">
                    <li><a href="deals.php">Shop all coffee</a></li>
                    <li><a href="deals.php?category%5B%5D=Brewing+Gear">Brewing gear</a></li>
                    <li><a href="faq.php">FAQ &amp; Shipping</a></li>
                    <li><a href="index.php#brew-guides">Brew guides</a></li>
                    <li><a href="about.php">Our story</a></li>
                </ul>
            </div>

            <div>
                <h3 class="sf-footer-heading">Store hours</h3>
                <p class="sf-footer-hours">Opening hours to be confirmed.</p>
                <p class="sf-footer-hours"><a href="contact.php">Locations &amp; contact</a></p>
            </div>

            <div>
                <h3 class="sf-footer-heading">Questions about your order?</h3>
                <p class="sf-footer-copy">Send our team a message and we’ll get back to you.</p>
                <a class="sf-btn sf-btn-dark" href="contact.php">Contact us</a>
            </div>
        </div>

        <div class="sf-footer-bottom">
            <span>&copy; 2026 Coffee / Co. All rights reserved.</span>
            <span>Fresh coffee, everyday rituals.</span>
        </div>
    </div>
</footer>

<script src="assets/js/home.js" defer></script>
<?php page_end(); ?>
