<?php
require_once 'config.php';

$db = getDB();

// Fetch all active doctors
$stmt = $db->query("SELECT * FROM doctors WHERE is_active = 1 ORDER BY id DESC");
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Doctor Cards</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-size: 48px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header p {
            font-size: 20px;
            opacity: 0.9;
        }
        
        .admin-link {
            display: inline-block;
            background: white;
            color: #764ba2;
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            margin-top: 20px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        .admin-link:hover {
            transform: translateY(-2px);
        }
        
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .doctor-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .doctor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .doctor-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            text-align: center;
            position: relative;
        }
        
        .doctor-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 4px solid white;
            margin: 0 auto 10px;
            overflow: hidden;
            background: white;
        }
        
        .doctor-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .doctor-name {
            color: white;
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .doctor-designation {
            color: rgba(255,255,255,0.9);
            font-size: 14px;
        }
        
        .doctor-body {
            padding: 20px;
        }
        
        .doctor-info {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            color: #666;
            font-size: 14px;
        }
        
        .doctor-info i {
            width: 20px;
            margin-right: 10px;
            color: #764ba2;
        }
        
        .doctor-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            flex: 1;
            padding: 10px;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: opacity 0.3s;
        }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .btn-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-share {
            background: #25D366;
            color: white;
        }
        
        .views-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            color: #764ba2;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .empty-state {
            text-align: center;
            color: white;
            margin-top: 100px;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
        }
        
        @media (max-width: 768px) {
            .header h1 { font-size: 32px; }
            .doctors-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏥 Digital Doctor Cards</h1>
            <p>Professional digital business cards for healthcare professionals</p>
            <a href="admin/" class="admin-link">⚙️ Admin Panel</a>
        </div>
        
        <?php if (count($doctors) > 0): ?>
        <div class="doctors-grid">
            <?php foreach ($doctors as $doctor): ?>
            <div class="doctor-card">
                <div class="doctor-header">
                    <div class="views-badge">👁️ <?php echo $doctor['views']; ?> views</div>
                    <div class="doctor-photo">
                        <?php if ($doctor['profile_photo']): ?>
                        <img src="<?php echo htmlspecialchars($doctor['profile_photo']); ?>" alt="<?php echo htmlspecialchars($doctor['name']); ?>">
                        <?php else: ?>
                        <div style="padding: 30px; font-size: 40px;">👨‍⚕️</div>
                        <?php endif; ?>
                    </div>
                    <div class="doctor-name"><?php echo htmlspecialchars($doctor['name']); ?></div>
                    <?php if ($doctor['designation']): ?>
                    <div class="doctor-designation"><?php echo htmlspecialchars($doctor['designation']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="doctor-body">
                    <?php if ($doctor['phone']): ?>
                    <div class="doctor-info">
                        <i>📞</i>
                        <?php echo htmlspecialchars($doctor['phone']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($doctor['email']): ?>
                    <div class="doctor-info">
                        <i>✉️</i>
                        <?php echo htmlspecialchars($doctor['email']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($doctor['company_name']): ?>
                    <div class="doctor-info">
                        <i>🏢</i>
                        <?php echo htmlspecialchars($doctor['company_name']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="doctor-actions">
                        <a href="profile.php?id=<?php echo $doctor['url_slug']; ?>" class="btn btn-view" target="_blank">
                            View Profile
                        </a>
                        <a href="https://wa.me/?text=<?php echo urlencode('Check out ' . $doctor['name'] . "'s digital card: " . SITE_URL . 'profile.php?id=' . $doctor['url_slug']); ?>" 
                           class="btn btn-share" target="_blank">
                            Share
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i>📋</i>
            <h2>No Doctor Profiles Yet</h2>
            <p>Click on Admin Panel to add your first doctor profile</p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>