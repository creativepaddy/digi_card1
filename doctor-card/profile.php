<?php
require_once 'config.php';

// Get doctor profile from URL
$slug = $_GET['id'] ?? '';
if (empty($slug)) {
    die("No profile specified");
}

$db = getDB();

// Fetch doctor data
$stmt = $db->prepare("SELECT * FROM doctors WHERE url_slug = ? AND is_active = 1");
$stmt->execute([$slug]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    die("Profile not found");
}

// Increment views
incrementViews($doctor['id']);
$doctor['views']++;

// Fetch related data
$stmt = $db->prepare("SELECT * FROM services WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctor['id']]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM gallery_images WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctor['id']]);
$gallery = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM videos WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctor['id']]);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM service_list WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctor['id']]);
$serviceList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM documents WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctor['id']]);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
<meta name="viewport" content="user-scalable=no, initial-scale=1.0, maximum-scale=1.0 minimal-ui">
<title><?php echo htmlspecialchars($doctor['name']); ?> - Digital Card</title>
<meta name="description" content="Digital Doctor Card for <?php echo htmlspecialchars($doctor['name']); ?>">

<!-- Original CSS files -->
<link href="files/common/css/font-awesome.min.css" rel="stylesheet" type="text/css">
<link href="files/css/template7.css" rel="stylesheet">
<link href="files/common/css/fonts.css" rel="stylesheet">
<link href="files/common/css/star-rating.css" rel="stylesheet">

<style>
    :root {
        --theme-color: <?php echo $doctor['theme_color']; ?>;
        --theme-color-light: <?php echo $doctor['theme_color']; ?>26;
    }
</style>
</head>
<body>

<div class="main-wrapper" id="home">
  <div class="companylogo">
    <?php if ($doctor['company_logo']): ?>
    <img src="<?php echo htmlspecialchars($doctor['company_logo']); ?>" class="img-responsive" alt="<?php echo htmlspecialchars($doctor['company_name']); ?>">
    <?php endif; ?>
  </div>
  <div class="views"><i class="fa fa-eye"></i> Views: <b><?php echo $doctor['views']; ?></b></div>
  <div class="clearfix"></div>
  
  <div class="headerbg">
    <div class="personface">
      <?php if ($doctor['profile_photo']): ?>
      <img src="<?php echo htmlspecialchars($doctor['profile_photo']); ?>" class="img-responsive" alt="<?php echo htmlspecialchars($doctor['name']); ?>" />
      <?php endif; ?>
    </div>
    <div class="text-center">
      <div class="personname"><span><?php echo htmlspecialchars($doctor['name']); ?></span></div>
      <?php if ($doctor['designation']): ?>
      <div class="companyname">
        <span class="designation"><?php echo htmlspecialchars($doctor['designation']); ?></span> 
        <?php if ($doctor['company_name']): ?>at <?php echo htmlspecialchars($doctor['company_name']); ?><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    
    <div class="clearfix"></div>
    <div class="contact-row">
      <?php if ($doctor['phone']): ?>
      <a class="contact-icon red" href="tel:<?php echo $doctor['phone']; ?>"><i class="fa fa-phone"></i></a>
      <?php endif; ?>
      
      <?php if ($doctor['whatsapp']): ?>
      <a class="contact-icon green" target="_blank" href="https://wa.me/91<?php echo $doctor['whatsapp']; ?>?text=Got%20reference%20from%20your%20Virtual%20Business%20Card">
        <i class="fa fa-whatsapp"></i>
      </a>
      <?php endif; ?>
      
      <?php if ($doctor['address']): ?>
      <a class="contact-icon blue" target="_blank" href="https://maps.google.com/?q=<?php echo urlencode($doctor['address']); ?>">
        <i class="fa fa-map-marker"></i>
      </a>
      <?php endif; ?>
      
      <?php if ($doctor['email']): ?>
      <a class="contact-icon yellow" target="_blank" href="mailto:<?php echo $doctor['email']; ?>">
        <i class="fa fa-envelope"></i>
      </a>
      <?php endif; ?>
    </div>
  </div>
  
  <div class="firstpagebottom">
    <ul class="firstpage share-btn">
      <?php if ($doctor['linkedin_url']): ?>
      <li><a href="<?php echo $doctor['linkedin_url']; ?>" target="_blank"><i class="share-btn-linkedin fa fa-linkedin"></i></a></li>
      <?php endif; ?>
      <?php if ($doctor['facebook_url']): ?>
      <li><a href="<?php echo $doctor['facebook_url']; ?>" target="_blank"><i class="share-btn-facebook fa fa-facebook"></i></a></li>
      <?php endif; ?>
      <?php if ($doctor['twitter_url']): ?>
      <li><a href="<?php echo $doctor['twitter_url']; ?>" target="_blank"><i class="share-btn-twitter fa fa-twitter"></i></a></li>
      <?php endif; ?>
      <?php if ($doctor['instagram_url']): ?>
      <li><a href="<?php echo $doctor['instagram_url']; ?>" target="_blank"><i class="share-btn-instagram fa fa-instagram"></i></a></li>
      <?php endif; ?>
    </ul>
    
    <div class="shadow-btn">
      <a href="javascript:void(0);" class="addphonebook"><i class="fa fa-download shadow-button-icon"></i>Add to Contact</a>
      <a onClick="openShareModal(this, 'vbc')" class="share"><i class="fa fa-share-alt"></i>Share</a>
    </div>
    
    <table class="contact-table">
      <tbody>
        <?php if ($doctor['address']): ?>
        <tr>
          <td><a target="_blank" href="https://maps.google.com/?q=<?php echo urlencode($doctor['address']); ?>">
            <i class="fa fa-map-marker inside-icon blue"></i></a></td>
          <td><a target="_blank" href="https://maps.google.com/?q=<?php echo urlencode($doctor['address']); ?>" class="contact-text">
            <?php echo htmlspecialchars($doctor['address']); ?></a></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($doctor['email']): ?>
        <tr>
          <td><a href="mailto:<?php echo $doctor['email']; ?>"><i class="fa fa-envelope inside-icon yellow"></i></a></td>
          <td><a href="mailto:<?php echo $doctor['email']; ?>" class="contact-text"><?php echo htmlspecialchars($doctor['email']); ?></a></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($doctor['website']): ?>
        <tr>
          <td><a target="_blank" href="<?php echo $doctor['website']; ?>"><i class="fa fa-globe inside-icon green"></i></a></td>
          <td><a target="_blank" href="<?php echo $doctor['website']; ?>" class="contact-text"><?php echo htmlspecialchars($doctor['website']); ?></a></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($doctor['phone']): ?>
        <tr>
          <td><a href="tel:<?php echo $doctor['phone']; ?>"><i class="fa fa-phone inside-icon red"></i></a></td>
          <td><a href="tel:<?php echo $doctor['phone']; ?>" class="contact-text">+91 <?php echo htmlspecialchars($doctor['phone']); ?></a></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
    <div class="p-20"></div>
  </div>
</div>

<!-- About Us Section -->
<div class="page-container" id="aboutus">
  <h2 class="section-heading">ABOUT US</h2>
  <table class="about-tbl">
    <tbody>
      <?php if ($doctor['company_name']): ?>
      <tr>
        <td class="td-label"><h3>Company Name</h3></td>
        <td>:</td>
        <td><?php echo htmlspecialchars($doctor['company_name']); ?></td>
      </tr>
      <?php endif; ?>
      
      <?php if ($doctor['year_established']): ?>
      <tr>
        <td class="td-label"><h3>Year of Est.</h3></td>
        <td>:</td>
        <td><?php echo htmlspecialchars($doctor['year_established']); ?></td>
      </tr>
      <?php endif; ?>
      
      <?php if ($doctor['nature_of_business']): ?>
      <tr>
        <td class="td-label"><h3>Nature of Business</h3></td>
        <td>:</td>
        <td><?php echo htmlspecialchars($doctor['nature_of_business']); ?></td>
      </tr>
      <?php endif; ?>
    </tbody>
  </table>
  
  <?php if ($doctor['about_description']): ?>
  <p class="about-txt"><?php echo nl2br(htmlspecialchars($doctor['about_description'])); ?></p>
  <?php endif; ?>
  
  <?php if (count($serviceList) > 0): ?>
  <h3>Our Services:</h3>
  <ul class="unorderedList">
    <?php foreach ($serviceList as $item): ?>
    <li><?php echo htmlspecialchars($item['item_text']); ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  
  <?php if (count($documents) > 0): ?>
  <h3>Documents</h3>
  <?php foreach ($documents as $doc): ?>
  <a class="download" href="<?php echo htmlspecialchars($doc['file_path']); ?>" download="">
    <div class="pdf-icon"><i class="fa fa-file-pdf-o"></i></div>
    <div class="pdf-number"><?php echo htmlspecialchars($doc['file_name']); ?></div>
    <div class="download-icon"><i class="fa fa-download"></i></div>
  </a>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Services Section -->
<?php if (count($services) > 0): ?>
<div class="page-container" id="products-services">
  <h2 class="section-heading">Services</h2>
  <div>
    <?php foreach ($services as $service): ?>
    <div class="card">
      <h3 class="card-title"><?php echo htmlspecialchars($service['title']); ?></h3>
      <p class="product-description"><?php echo nl2br(htmlspecialchars($service['description'])); ?></p>
      <?php if ($service['image']): ?>
      <img onClick="openImageModal(this)" alt="<?php echo htmlspecialchars($service['title']); ?>" 
           src="<?php echo htmlspecialchars($service['image']); ?>" style="width:100%;margin-bottom: 15px;">
      <?php endif; ?>
      <div class="product-enquiry-section">
        <div class="product-price">Price: <?php echo htmlspecialchars($service['price']); ?></div>
        <a href="https://wa.me/91<?php echo $doctor['whatsapp']; ?>?text=Hi,%20I%20am%20interested%20in%20your%20service:%20<?php echo urlencode($service['title']); ?>" 
           target="blank" class="product-enquiry-btn">Enquiry</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Payment Section -->
<?php if ($doctor['paytm_number'] || $doctor['phonepe_number'] || $doctor['googlepay_number'] || $doctor['bank_name']): ?>
<div class="page-container" id="payment">
  <h2 class="section-heading">Payment</h2>
  <div>
    <table class="about-tbl">
      <tbody>
        <?php if ($doctor['paytm_number']): ?>
        <tr>
          <td width="50%" class="td-label"><h3>Paytm Number</h3></td>
          <td>:</td>
          <td><?php echo htmlspecialchars($doctor['paytm_number']); ?></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($doctor['phonepe_number']): ?>
        <tr>
          <td width="50%" class="td-label"><h3>Phone Pe Number</h3></td>
          <td>:</td>
          <td><?php echo htmlspecialchars($doctor['phonepe_number']); ?></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($doctor['googlepay_number']): ?>
        <tr>
          <td width="50%" class="td-label"><h3>Google Pay Number</h3></td>
          <td>:</td>
          <td><?php echo htmlspecialchars($doctor['googlepay_number']); ?></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
    
    <?php if ($doctor['bank_name']): ?>
    <h3 align="center">Account Details:</h3>
    <table class="about-tbl">
      <tbody>
        <tr>
          <td width="50%" bgcolor="#f5f5f5" class="td-label"><h3>Bank Name</h3></td>
          <td bgcolor="#f5f5f5">:</td>
          <td bgcolor="#f5f5f5"><?php echo htmlspecialchars($doctor['bank_name']); ?></td>
        </tr>
        <?php if ($doctor['account_holder']): ?>
        <tr>
          <td width="50%" class="td-label"><h3>Account Holder Name</h3></td>
          <td>:</td>
          <td><?php echo htmlspecialchars($doctor['account_holder']); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($doctor['account_number']): ?>
        <tr>
          <td width="50%" bgcolor="#f5f5f5" class="td-label"><h3>Account Number</h3></td>
          <td bgcolor="#f5f5f5">:</td>
          <td bgcolor="#f5f5f5"><?php echo htmlspecialchars($doctor['account_number']); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($doctor['account_type']): ?>
        <tr>
          <td width="50%" class="td-label"><h3>Account Type</h3></td>
          <td>:</td>
          <td><?php echo htmlspecialchars($doctor['account_type']); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($doctor['ifsc_code']): ?>
        <tr>
          <td width="50%" bgcolor="#f5f5f5" class="td-label"><h3>IFSC code</h3></td>
          <td bgcolor="#f5f5f5">:</td>
          <td bgcolor="#f5f5f5"><?php echo htmlspecialchars($doctor['ifsc_code']); ?></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
    <?php endif; ?>
    
    <?php if ($doctor['paytm_qr'] || $doctor['googlepay_qr'] || $doctor['phonepe_qr']): ?>
    <h3 align="center">QR codes:</h3>
    <?php if ($doctor['paytm_qr']): ?>
    <div>
      <h4>Paytm</h4>
      <img src="<?php echo htmlspecialchars($doctor['paytm_qr']); ?>" class="qr-image">
    </div>
    <?php endif; ?>
    <?php if ($doctor['googlepay_qr']): ?>
    <div>
      <h4>Google Pay</h4>
      <img src="<?php echo htmlspecialchars($doctor['googlepay_qr']); ?>" class="qr-image">
    </div>
    <?php endif; ?>
    <?php if ($doctor['phonepe_qr']): ?>
    <div>
      <h4>PhonePe</h4>
      <img src="<?php echo htmlspecialchars($doctor['phonepe_qr']); ?>" class="qr-image">
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Gallery Section -->
<?php if (count($gallery) > 0): ?>
<div class="page-container" id="photogallery">
  <h2 class="section-heading">GALLERY</h2>
  <div class="p-10"></div>
  <div class="images-container">
    <?php foreach ($gallery as $image): ?>
    <div class="image-wrapper">
      <img onClick="openImageModal(this)" alt="<?php echo htmlspecialchars($image['caption']); ?>" 
           src="<?php echo htmlspecialchars($image['image_path']); ?>" style="width:100%">
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Videos Section -->
<?php if (count($videos) > 0): ?>
<div class="page-container" id="videogallery">
  <h2 class="section-heading">Videos</h2>
  <div class="p-10"></div>
  <div>
    <?php foreach ($videos as $video): ?>
    <div class="card" style="padding: 10px">
      <?php 
      // Extract YouTube video ID
      preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video['youtube_url'], $matches);
      $videoId = $matches[1] ?? '';
      if ($videoId):
      ?>
      <iframe width="100%" src="https://www.youtube.com/embed/<?php echo $videoId; ?>" 
              title="YouTube video player" frameborder="0" 
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
              allowfullscreen></iframe>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="section-close"></div>
</div>
<?php endif; ?>

<div class="copyright">
  <div class="copyright-inner">© 2024 <a href="<?php echo $doctor['website']; ?>" target="_blank"><?php echo htmlspecialchars($doctor['company_name']); ?></a></div>
</div>

<!-- Footer Menu -->
<div class="footer">
  <ul class="footer-menu">
    <li><a class="footer-menu-link red" href="#home"><i class="footer-menu-icon fa fa-home"></i><div class="footer-menu-text">HOME</div></a></li>
    <li><a class="footer-menu-link green" href="#aboutus"><i class="footer-menu-icon fa fa-user"></i><div class="footer-menu-text">ABOUT US</div></a></li>
    <?php if (count($services) > 0): ?>
    <li><a class="footer-menu-link blue" href="#products-services"><i class="footer-menu-icon fa fa-shopping-cart"></i><div class="footer-menu-text">SERVICES</div></a></li>
    <?php endif; ?>
    <?php if ($doctor['paytm_number'] || $doctor['bank_name']): ?>
    <li><a class="footer-menu-link yellow" href="#payment"><i class="footer-menu-icon fa fa-inr"></i><div class="footer-menu-text">PAYMENT</div></a></li>
    <?php endif; ?>
    <?php if (count($gallery) > 0): ?>
    <li><a class="footer-menu-link navyblue" href="#photogallery"><i class="footer-menu-icon fa fa-picture-o"></i><div class="footer-menu-text">GALLERY</div></a></li>
    <?php endif; ?>
    <?php if (count($videos) > 0): ?>
    <li><a class="footer-menu-link purple" href="#videogallery"><i class="footer-menu-icon fa fa-youtube-square"></i><div class="footer-menu-text">VIDEOS</div></a></li>
    <?php endif; ?>
  </ul>
</div>

<!-- Modal popups (same as original) -->
<div id="imageModal" class="modal">
  <span class="close" id="imageModalClose">&times;</span>
  <img class="modal-content fadeIn" id="img01" alt="">
  <div id="caption"></div>
</div>

<div id="shareModal" class="modal share-modal">
  <div class="share-form fadeInUpBig">
    <div class="share-form-header">
      <h3 class="share-form-header-text">Share Card</h3>
      <span class="close" id="shareModalClose">&times;</span>
    </div>
    <div class="share-form-buttons-container">
      <div class="share-btn-heading">
        <img src="files/images/tild-arrow.svg" class="share-btn-arrow" alt="">
        <div class="share-btn-heading-text">Share my Virtual Doctor Card in your network.</div>
      </div>
      <ul class="share-btn">
        <li><i class="share-btn-whatsapp fa fa-whatsapp"></i></li>
        <li><i class="share-btn-sms fa fa-comments"></i></li>
        <li><i class="share-btn-facebook fa fa-facebook-f"></i></li>
        <li><i class="share-btn-twitter fa fa-twitter"></i></li>
        <li><i class="share-btn-skype fa fa-skype"></i></li>
        <li><i class="share-btn-pinterest fa fa-pinterest"></i></li>
        <li><i class="share-btn-linkedin fa fa-linkedin"></i></li>
        <li><i class="share-btn-mail fa fa-envelope"></i></li>
      </ul>
    </div>
  </div>
</div>

<script src="files/common/js/star-rating.js"></script>
<script src="files/common/js/script.js"></script>
</body>
</html>