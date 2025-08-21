<?php
require_once '../config.php';

$db = getDB();
$doctorId = $_GET['doctor_id'] ?? 1; // Default to first doctor
$message = '';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_service') {
        $image = '';
        if (!empty($_FILES['image']['name'])) {
            $image = uploadFile($_FILES['image'], 'services');
        }
        
        $stmt = $db->prepare("INSERT INTO services (doctor_id, title, description, price, image, display_order) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$doctorId, $_POST['title'], $_POST['description'], $_POST['price'], $image, $_POST['order'] ?? 0]);
        
        echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        exit;
    }
    
    if ($action === 'add_gallery_images') {
        $uploaded = [];
        foreach ($_FILES['images']['name'] as $key => $name) {
            $file = [
                'name' => $_FILES['images']['name'][$key],
                'type' => $_FILES['images']['type'][$key],
                'tmp_name' => $_FILES['images']['tmp_name'][$key],
                'error' => $_FILES['images']['error'][$key],
                'size' => $_FILES['images']['size'][$key]
            ];
            
            $path = uploadFile($file, 'gallery');
            if ($path) {
                $stmt = $db->prepare("INSERT INTO gallery_images (doctor_id, image_path, caption, display_order) VALUES (?, ?, ?, ?)");
                $stmt->execute([$doctorId, $path, '', 0]);
                $uploaded[] = ['id' => $db->lastInsertId(), 'path' => $path];
            }
        }
        
        echo json_encode(['success' => true, 'images' => $uploaded]);
        exit;
    }
    
    if ($action === 'add_video') {
        $stmt = $db->prepare("INSERT INTO videos (doctor_id, youtube_url, title, display_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$doctorId, $_POST['url'], $_POST['title'], $_POST['order'] ?? 0]);
        
        echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        exit;
    }
    
    if ($action === 'delete_item') {
        $table = $_POST['table'];
        $id = $_POST['id'];
        
        // Validate table name
        if (in_array($table, ['services', 'gallery_images', 'videos', 'service_list'])) {
            $stmt = $db->prepare("DELETE FROM $table WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
    
    if ($action === 'update_order') {
        $table = $_POST['table'];
        $items = json_decode($_POST['items'], true);
        
        if (in_array($table, ['services', 'gallery_images', 'videos', 'service_list'])) {
            foreach ($items as $order => $id) {
                $stmt = $db->prepare("UPDATE $table SET display_order = ? WHERE id = ?");
                $stmt->execute([$order, $id]);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

// Fetch doctor info
$stmt = $db->prepare("SELECT * FROM doctors WHERE id = ?");
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch content
$stmt = $db->prepare("SELECT * FROM services WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctorId]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM gallery_images WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctorId]);
$gallery = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM videos WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctorId]);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT * FROM service_list WHERE doctor_id = ? ORDER BY display_order");
$stmt->execute([$doctorId]);
$serviceList = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Content - <?php echo htmlspecialchars($doctor['name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header h1 { color: #e91e63; }
        
        .back-link { display: inline-block; margin-bottom: 10px; color: #e91e63; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        
        .section { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .section h2 { color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e91e63; }
        
        .add-form { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 10px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 12px; color: #666; margin-bottom: 3px; }
        .form-group input, .form-group textarea { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        
        .btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-primary { background: #e91e63; color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-success { background: #4CAF50; color: white; }
        
        .sortable-list { list-style: none; padding: 0; }
        .sortable-item { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 8px; cursor: move; display: flex; justify-content: space-between; align-items: center; }
        .sortable-item.dragging { opacity: 0.5; }
        .sortable-item:hover { background: #f0f0f0; }
        
        .item-content { flex: 1; }
        .item-title { font-weight: bold; color: #333; margin-bottom: 5px; }
        .item-desc { color: #666; font-size: 14px; }
        .item-image { width: 80px; height: 80px; object-fit: cover; border-radius: 4px; margin-right: 15px; }
        
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; }
        .gallery-item { position: relative; border: 2px solid #ddd; border-radius: 8px; overflow: hidden; cursor: move; }
        .gallery-item.dragging { opacity: 0.5; }
        .gallery-item img { width: 100%; height: 150px; object-fit: cover; }
        .gallery-item .delete-btn { position: absolute; top: 5px; right: 5px; background: rgba(244, 67, 54, 0.9); color: white; border: none; padding: 5px 10px; cursor: pointer; border-radius: 4px; font-size: 12px; }
        
        .dropzone { border: 3px dashed #e91e63; border-radius: 8px; padding: 30px; text-align: center; cursor: pointer; transition: all 0.3s; background: #fce4ec; }
        .dropzone:hover { background: #f8bbd0; }
        .dropzone.dragover { background: #f48fb1; border-color: #c2185b; }
        
        .video-item { display: flex; align-items: center; background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 10px; }
        .video-item iframe { width: 200px; height: 120px; margin-right: 15px; border-radius: 4px; }
        
        .loading { display: none; text-align: center; padding: 20px; }
        .loading.active { display: block; }
        
        .empty-state { text-align: center; padding: 40px; color: #999; }
        .empty-state i { font-size: 48px; display: block; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="index.php" class="back-link">← Back to Admin Panel</a>
            <h1>Manage Content for: <?php echo htmlspecialchars($doctor['name']); ?></h1>
            <p>Drag and drop to reorder items. Changes are saved automatically.</p>
        </div>
        
        <!-- Services Section -->
        <div class="section">
            <h2>🩺 Services</h2>
            
            <div class="add-form">
                <form id="add-service-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Service Title</label>
                            <input type="text" id="service-title" required>
                        </div>
                        <div class="form-group">
                            <label>Price</label>
                            <input type="text" id="service-price" placeholder="₹1500/session">
                        </div>
                        <div class="form-group">
                            <label>Image</label>
                            <input type="file" id="service-image" accept="image/*">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="service-description" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Service</button>
                </form>
            </div>
            
            <ul class="sortable-list" id="services-list" data-table="services">
                <?php foreach ($services as $service): ?>
                <li class="sortable-item" data-id="<?php echo $service['id']; ?>">
                    <?php if ($service['image']): ?>
                    <img src="../<?php echo $service['image']; ?>" class="item-image">
                    <?php endif; ?>
                    <div class="item-content">
                        <div class="item-title"><?php echo htmlspecialchars($service['title']); ?></div>
                        <div class="item-desc"><?php echo htmlspecialchars($service['description']); ?></div>
                        <div class="item-desc">Price: <?php echo htmlspecialchars($service['price']); ?></div>
                    </div>
                    <button class="btn btn-danger" onclick="deleteItem('services', <?php echo $service['id']; ?>)">Delete</button>
                </li>
                <?php endforeach; ?>
            </ul>
            
            <?php if (empty($services)): ?>
            <div class="empty-state">
                <i>🏥</i>
                <p>No services added yet</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Gallery Section -->
        <div class="section">
            <h2>🖼️ Photo Gallery</h2>
            
            <div class="dropzone" id="gallery-dropzone">
                <p>📸 Drop images here or click to select</p>
                <p style="font-size: 12px; color: #666; margin-top: 5px;">You can select multiple images</p>
                <input type="file" id="gallery-input" multiple accept="image/*" style="display: none;">
            </div>
            
            <div class="gallery-grid sortable-grid" id="gallery-grid" data-table="gallery_images">
                <?php foreach ($gallery as $image): ?>
                <div class="gallery-item" data-id="<?php echo $image['id']; ?>">
                    <img src="../<?php echo $image['image_path']; ?>" alt="Gallery Image">
                    <button class="delete-btn" onclick="deleteItem('gallery_images', <?php echo $image['id']; ?>)">×</button>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($gallery)): ?>
            <div class="empty-state">
                <i>🖼️</i>
                <p>No images in gallery</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Videos Section -->
        <div class="section">
            <h2>📹 Videos</h2>
            
            <div class="add-form">
                <form id="add-video-form">
                    <div class="form-row">
                        <div class="form-group" style="flex: 2;">
                            <label>YouTube URL</label>
                            <input type="url" id="video-url" placeholder="https://www.youtube.com/watch?v=..." required>
                        </div>
                        <div class="form-group">
                            <label>Title (optional)</label>
                            <input type="text" id="video-title">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Video</button>
                </form>
            </div>
            
            <div id="videos-list" data-table="videos">
                <?php foreach ($videos as $video): ?>
                <?php 
                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video['youtube_url'], $matches);
                $videoId = $matches[1] ?? '';
                ?>
                <div class="video-item" data-id="<?php echo $video['id']; ?>">
                    <?php if ($videoId): ?>
                    <iframe src="https://www.youtube.com/embed/<?php echo $videoId; ?>" frameborder="0"></iframe>
                    <?php endif; ?>
                    <div class="item-content">
                        <div class="item-title"><?php echo htmlspecialchars($video['title'] ?: 'Video'); ?></div>
                        <div class="item-desc"><?php echo htmlspecialchars($video['youtube_url']); ?></div>
                    </div>
                    <button class="btn btn-danger" onclick="deleteItem('videos', <?php echo $video['id']; ?>)">Delete</button>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($videos)): ?>
            <div class="empty-state">
                <i>📹</i>
                <p>No videos added yet</p>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="loading" id="loading">
            <p>⏳ Processing...</p>
        </div>
    </div>
    
    <script>
        // Drag and Drop for sortable lists
        function initSortable(selector, isGrid = false) {
            const container = document.querySelector(selector);
            if (!container) return;
            
            let draggedElement = null;
            
            const items = container.querySelectorAll(isGrid ? '.gallery-item' : '.sortable-item');
            
            items.forEach(item => {
                item.draggable = true;
                
                item.addEventListener('dragstart', (e) => {
                    draggedElement = item;
                    item.classList.add('dragging');
                });
                
                item.addEventListener('dragend', (e) => {
                    item.classList.remove('dragging');
                    saveOrder(container);
                });
                
                item.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    const afterElement = getDragAfterElement(container, e.clientY, isGrid);
                    if (afterElement == null) {
                        container.appendChild(draggedElement);
                    } else {
                        container.insertBefore(draggedElement, afterElement);
                    }
                });
            });
        }
        
        function getDragAfterElement(container, y, isGrid) {
            const draggableElements = [...container.querySelectorAll(isGrid ? '.gallery-item:not(.dragging)' : '.sortable-item:not(.dragging)')];
            
            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                
                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                } else {
                    return closest;
                }
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }
        
        function saveOrder(container) {
            const table = container.dataset.table;
            const items = container.querySelectorAll('[data-id]');
            const ids = Array.from(items).map(item => item.dataset.id);
            
            fetch('manage-content.php?doctor_id=<?php echo $doctorId; ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `ajax=1&action=update_order&table=${table}&items=${JSON.stringify(ids)}`
            });
        }
        
        // Initialize sortables
        initSortable('#services-list');
        initSortable('#gallery-grid', true);
        
        // Gallery dropzone
        const galleryDropzone = document.getElementById('gallery-dropzone');
        const galleryInput = document.getElementById('gallery-input');
        
        galleryDropzone.addEventListener('click', () => galleryInput.click());
        
        galleryDropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            galleryDropzone.classList.add('dragover');
        });
        
        galleryDropzone.addEventListener('dragleave', () => {
            galleryDropzone.classList.remove('dragover');
        });
        
        galleryDropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            galleryDropzone.classList.remove('dragover');
            handleGalleryFiles(e.dataTransfer.files);
        });
        
        galleryInput.addEventListener('change', (e) => {
            handleGalleryFiles(e.target.files);
        });
        
        function handleGalleryFiles(files) {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'add_gallery_images');
            
            for (let i = 0; i < files.length; i++) {
                formData.append('images[]', files[i]);
            }
            
            document.getElementById('loading').classList.add('active');
            
            fetch('manage-content.php?doctor_id=<?php echo $doctorId; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            })
            .finally(() => {
                document.getElementById('loading').classList.remove('active');
            });
        }
        
        // Add service
        document.getElementById('add-service-form').addEventListener('submit', (e) => {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'add_service');
            formData.append('title', document.getElementById('service-title').value);
            formData.append('description', document.getElementById('service-description').value);
            formData.append('price', document.getElementById('service-price').value);
            
            const imageFile = document.getElementById('service-image').files[0];
            if (imageFile) {
                formData.append('image', imageFile);
            }
            
            fetch('manage-content.php?doctor_id=<?php echo $doctorId; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        });
        
        // Add video
        document.getElementById('add-video-form').addEventListener('submit', (e) => {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'add_video');
            formData.append('url', document.getElementById('video-url').value);
            formData.append('title', document.getElementById('video-title').value);
            
            fetch('manage-content.php?doctor_id=<?php echo $doctorId; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        });
        
        // Delete item
        function deleteItem(table, id) {
            if (confirm('Are you sure you want to delete this item?')) {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'delete_item');
                formData.append('table', table);
                formData.append('id', id);
                
                fetch('manage-content.php?doctor_id=<?php echo $doctorId; ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }
    </script>
</body>
</html>