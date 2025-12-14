<?php
require_once '../config.php';
require_once '../auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$conn = getDBConnection();

// Get location photos count
$result = $conn->query("SELECT COUNT(*) as total FROM location_photos");
$totalPhotos = $result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Management - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Leaflet CSS for Map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .sidebar {
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            color: white;
            min-height: 100vh;
        }
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Map Styles */
        #map {
            height: 500px;
            border-radius: 12px;
            cursor: crosshair;
        }
        
        .photo-marker {
            background-color: white;
            border: 3px solid #2563eb;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: all 0.3s;
            position: relative;
        }
        
        .photo-marker:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        
        .photo-marker i {
            color: #2563eb;
        }
        
        .photo-marker.has-photos {
            border-color: #10b981;
            background-color: #10b981;
        }
        
        .photo-marker.has-photos i {
            color: white;
        }
        
        .delete-marker-btn {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            border: 2px solid white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            color: white;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 1000;
        }
        
        .photo-marker:hover .delete-marker-btn {
            opacity: 1;
        }
        
        .photo-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
            margin-top: 20px;
        }
        
        .photo-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
            cursor: pointer;
        }
        
        .photo-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .photo-item:hover img {
            transform: scale(1.05);
        }
        
        .photo-count {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background-color: rgba(0,0,0,0.7);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-area:hover {
            border-color: #2563eb;
            background-color: rgba(37, 99, 235, 0.05);
        }
        
        .location-photos {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .location-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .location-title {
            margin: 0;
        }
        
        .map-controls {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1000;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .custom-marker-popup .leaflet-popup-content-wrapper {
            border-radius: 12px;
        }
        
        .delete-photo-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(220, 53, 69, 0.9);
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .photo-item:hover .delete-photo-btn {
            opacity: 1;
        }
        
        .delete-location-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(220, 53, 69, 0.9);
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-4">
                    <h4 class="text-white">Admin Panel</h4>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="manage-budget.php">
                        <i class="fas fa-chart-pie me-2"></i> Budget Management
                    </a>
                    <a class="nav-link" href="manage-projects.php">
                        <i class="fas fa-tasks me-2"></i> Project Management
                    </a>
                    <a class="nav-link" href="manage-documents.php">
                        <i class="fas fa-file-alt me-2"></i> Document Management
                    </a>
                    <a class="nav-link active" href="manage-photos.php">
                        <i class="fas fa-camera me-2"></i> Photo Management
                    </a>
                    <a class="nav-link" href="feedback.php">
                        <i class="fas fa-comments me-2"></i> Feedback
                    </a>
                    <a class="nav-link" href="../auth.php?logout=true">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Photo Management</h2>
                    <span>Welcome, <?php echo $_SESSION['full_name']; ?>!</span>
                </div>

                <!-- Map Section -->
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Barangay Interactive Photo Map</h5>
                                <div>
                                    <small class="text-muted me-3">Click anywhere on the map to add photos</small>
                                    <button class="btn btn-primary btn-sm me-2" onclick="enableAddMode()">
                                        <i class="fas fa-plus me-1"></i> Add Photos to Map
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="enableDeleteMode()">
                                        <i class="fas fa-trash me-1"></i> Delete Locations
                                    </button>
                                </div>
                            </div>
                            <div class="card-body position-relative">
                                <div class="map-controls">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="addModeToggle" checked>
                                        <label class="form-check-label" for="addModeToggle">Add Mode</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="deleteModeToggle">
                                        <label class="form-check-label" for="deleteModeToggle">Delete Mode</label>
                                    </div>
                                </div>
                                <div id="map"></div>
                                <div id="deleteHelp" class="alert alert-warning mt-3 d-none">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Delete Mode Active:</strong> Click on any marker to delete the entire location and all its photos.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Photo Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadModalTitle">Add Photos to Location</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="locationName" class="form-label">Location Name</label>
                        <input type="text" class="form-control" id="locationName" placeholder="Enter location name (e.g., Community Park, Market Area)">
                    </div>
                    <div class="mb-3">
                        <label for="locationDescription" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="locationDescription" rows="2" placeholder="Brief description of this location"></textarea>
                    </div>
                    <div class="upload-area" id="uploadArea">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                        <p class="mb-2">Drag & drop photos here or click to browse</p>
                        <p class="text-muted small">Supports JPG, PNG (Max 5MB each)</p>
                        <input type="file" id="fileInput" multiple accept="image/*" style="display: none;">
                    </div>
                    <div id="uploadPreview" class="mt-3 d-none">
                        <h6>Selected Photos:</h6>
                        <div class="photo-gallery" id="previewGallery"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="uploadBtn">Upload Photos</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Location Photos Modal -->
    <div class="modal fade" id="photosModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="photosModalTitle">Location Photos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="location-header">
                        <div>
                            <h4 class="location-title" id="locationTitle">Location Name</h4>
                            <p class="text-muted mb-0" id="locationCoords"></p>
                        </div>
                        <div>
                            <button class="btn btn-outline-primary btn-sm me-2" onclick="addMorePhotos()">
                                <i class="fas fa-plus me-1"></i>Add More Photos
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="deleteLocation()">
                                <i class="fas fa-trash me-1"></i>Delete Location
                            </button>
                        </div>
                    </div>
                    <div class="location-photos" id="locationPhotos">
                        <!-- Photos will be dynamically added here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        // Global variables
        let map;
        let markers = {};
        let addMode = true;
        let deleteMode = false;
        let currentLocation = null;

        // Initialize the map
        function initMap() {
            map = L.map('map').setView([11.0513, 124.0055], 14); // Bogo City coordinates
            
            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Load existing markers from localStorage
            loadExistingMarkers();

            // Add click event to map for adding new locations
            map.on('click', function(e) {
                if (addMode) {
                    openUploadModal(e.latlng);
                }
            });

            // Add mode toggle
            document.getElementById('addModeToggle').addEventListener('change', function(e) {
                addMode = e.target.checked;
                if (addMode) {
                    deleteMode = false;
                    document.getElementById('deleteModeToggle').checked = false;
                    map.getContainer().style.cursor = 'crosshair';
                    document.getElementById('deleteHelp').classList.add('d-none');
                } else {
                    map.getContainer().style.cursor = '';
                }
            });

            // Delete mode toggle
            document.getElementById('deleteModeToggle').addEventListener('change', function(e) {
                deleteMode = e.target.checked;
                if (deleteMode) {
                    addMode = false;
                    document.getElementById('addModeToggle').checked = false;
                    map.getContainer().style.cursor = 'pointer';
                    document.getElementById('deleteHelp').classList.remove('d-none');
                } else {
                    map.getContainer().style.cursor = '';
                    document.getElementById('deleteHelp').classList.add('d-none');
                }
            });
        }

        // Open upload modal when clicking on map
        function openUploadModal(latlng) {
            currentLocation = latlng;
            const modal = new bootstrap.Modal(document.getElementById('uploadModal'));
            document.getElementById('uploadModalTitle').textContent = 'Add Photos to New Location';
            document.getElementById('locationName').value = '';
            document.getElementById('locationDescription').value = '';
            modal.show();
        }

        // Load existing markers from localStorage
        function loadExistingMarkers() {
            const savedLocations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
            
            Object.keys(savedLocations).forEach(locationId => {
                const location = savedLocations[locationId];
                addMarkerToMap(locationId, location);
            });
        }

        // Add marker to map
        function addMarkerToMap(locationId, location) {
            // Create marker element
            const markerElement = document.createElement('div');
            markerElement.className = `photo-marker ${location.photos.length > 0 ? 'has-photos' : ''}`;
            markerElement.innerHTML = `
                <i class="fas fa-camera"></i>
                ${location.photos.length > 0 ? `<div class="photo-count">${location.photos.length}</div>` : ''}
                <div class="delete-marker-btn" onclick="deleteLocationFromMap('${locationId}', event)">
                    <i class="fas fa-times"></i>
                </div>
            `;
            
            const marker = L.marker(location.latlng, {
                icon: L.divIcon({
                    html: markerElement,
                    className: 'custom-marker',
                    iconSize: [40, 40],
                    iconAnchor: [20, 20]
                })
            }).addTo(map);
            
            marker.on('click', function(e) {
                if (deleteMode) {
                    deleteLocationFromMap(locationId, e);
                } else {
                    showLocationPhotos(locationId);
                }
            });
            
            // Custom popup with delete option
            const popupContent = `
                <div class="text-center">
                    <h6>${location.name}</h6>
                    <p class="mb-1">${location.photos.length} photo${location.photos.length !== 1 ? 's' : ''}</p>
                    <small class="text-muted">${location.description || 'No description'}</small>
                    <div class="mt-2">
                        <button class="btn btn-sm btn-primary me-1" onclick="showLocationPhotos('${locationId}')">
                            View Photos
                        </button>
                        <button class="btn btn-sm btn-outline-secondary me-1" onclick="addMorePhotosToLocation('${locationId}')">
                            Add Photos
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteLocationFromMap('${locationId}')">
                            Delete
                        </button>
                    </div>
                </div>
            `;
            
            marker.bindPopup(popupContent);
            
            markers[locationId] = marker;
        }

        // Show photos for a specific location
        function showLocationPhotos(locationId) {
            const locations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
            const location = locations[locationId];
            
            if (!location) return;
            
            const modalTitle = document.getElementById('photosModalTitle');
            const locationTitle = document.getElementById('locationTitle');
            const locationCoords = document.getElementById('locationCoords');
            const locationPhotos = document.getElementById('locationPhotos');
            
            modalTitle.textContent = `${location.name} Photos`;
            locationTitle.textContent = location.name;
            locationCoords.textContent = `Location: ${location.latlng.lat.toFixed(4)}, ${location.latlng.lng.toFixed(4)}`;
            
            // Store current location for adding more photos
            currentLocation = location.latlng;
            window.currentLocationId = locationId;
            
            // Clear previous photos
            locationPhotos.innerHTML = '';
            
            // Add photos to the modal
            if (location.photos.length > 0) {
                location.photos.forEach((photo, index) => {
                    const photoItem = document.createElement('div');
                    photoItem.className = 'photo-item position-relative';
                    photoItem.innerHTML = `
                        <img src="${photo.url}" alt="${location.name}" class="img-fluid rounded">
                        <button type="button" class="delete-photo-btn" onclick="deletePhoto('${locationId}', ${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    locationPhotos.appendChild(photoItem);
                });
            } else {
                locationPhotos.innerHTML = `
                    <div class="text-center py-4">
                        <i class="fas fa-images fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No photos yet for this location</p>
                    </div>
                `;
            }
            
            // Show the modal
            const photosModal = new bootstrap.Modal(document.getElementById('photosModal'));
            photosModal.show();
        }

        // Delete a photo from location
        function deletePhoto(locationId, photoIndex) {
            if (!confirm('Are you sure you want to delete this photo?')) return;
            
            const locations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
            if (locations[locationId] && locations[locationId].photos[photoIndex]) {
                locations[locationId].photos.splice(photoIndex, 1);
                localStorage.setItem('barangayLocations', JSON.stringify(locations));
                showLocationPhotos(locationId);
                updateMarker(locationId);
            }
        }

        // Delete entire location from map
        function deleteLocationFromMap(locationId, event) {
            if (event) {
                event.stopPropagation();
            }
            
            const locations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
            const location = locations[locationId];
            
            if (!location) return;
            
            if (confirm(`Are you sure you want to delete "${location.name}" and all its ${location.photos.length} photo(s)? This action cannot be undone.`)) {
                // Remove marker from map
                if (markers[locationId]) {
                    map.removeLayer(markers[locationId]);
                    delete markers[locationId];
                }
                
                // Remove from localStorage
                delete locations[locationId];
                localStorage.setItem('barangayLocations', JSON.stringify(locations));
                
                // Close any open popups or modals
                map.closePopup();
                
                // If photos modal is open for this location, close it
                const photosModal = bootstrap.Modal.getInstance(document.getElementById('photosModal'));
                if (photosModal) {
                    photosModal.hide();
                }
                
                // Show success message
                alert(`Location "${location.name}" has been deleted successfully.`);
            }
        }

        // Delete location from photos modal
        function deleteLocation() {
            if (window.currentLocationId) {
                deleteLocationFromMap(window.currentLocationId);
                
                // Close the photos modal
                const photosModal = bootstrap.Modal.getInstance(document.getElementById('photosModal'));
                if (photosModal) {
                    photosModal.hide();
                }
            }
        }

        // Add more photos to existing location
        function addMorePhotosToLocation(locationId) {
            const locations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
            const location = locations[locationId];
            
            if (!location) return;
            
            currentLocation = location.latlng;
            window.currentLocationId = locationId;
            
            const modal = new bootstrap.Modal(document.getElementById('uploadModal'));
            document.getElementById('uploadModalTitle').textContent = `Add Photos to ${location.name}`;
            document.getElementById('locationName').value = location.name;
            document.getElementById('locationDescription').value = location.description || '';
            modal.show();
        }

        // Add more photos from photos modal
        function addMorePhotos() {
            const photosModal = bootstrap.Modal.getInstance(document.getElementById('photosModal'));
            photosModal.hide();
            
            setTimeout(() => {
                const modal = new bootstrap.Modal(document.getElementById('uploadModal'));
                document.getElementById('uploadModalTitle').textContent = `Add More Photos to ${document.getElementById('locationTitle').textContent}`;
                modal.show();
            }, 500);
        }

        // Update marker appearance
        function updateMarker(locationId) {
            const locations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
            const location = locations[locationId];
            
            if (markers[locationId] && location) {
                const hasPhotos = location.photos.length > 0;
                const markerElement = markers[locationId].getElement();
                markerElement.className = `photo-marker ${hasPhotos ? 'has-photos' : ''}`;
                markerElement.innerHTML = `
                    <i class="fas fa-camera"></i>
                    ${hasPhotos ? `<div class="photo-count">${location.photos.length}</div>` : ''}
                    <div class="delete-marker-btn" onclick="deleteLocationFromMap('${locationId}', event)">
                        <i class="fas fa-times"></i>
                    </div>
                `;
            }
        }

        // Enable add mode
        function enableAddMode() {
            addMode = true;
            deleteMode = false;
            document.getElementById('addModeToggle').checked = true;
            document.getElementById('deleteModeToggle').checked = false;
            map.getContainer().style.cursor = 'crosshair';
            document.getElementById('deleteHelp').classList.add('d-none');
        }

        // Enable delete mode
        function enableDeleteMode() {
            deleteMode = true;
            addMode = false;
            document.getElementById('deleteModeToggle').checked = true;
            document.getElementById('addModeToggle').checked = false;
            map.getContainer().style.cursor = 'pointer';
            document.getElementById('deleteHelp').classList.remove('d-none');
        }

        // File upload functionality
        function initFileUpload() {
            const uploadArea = document.getElementById('uploadArea');
            const fileInput = document.getElementById('fileInput');
            const uploadPreview = document.getElementById('uploadPreview');
            const previewGallery = document.getElementById('previewGallery');
            const uploadBtn = document.getElementById('uploadBtn');
            
            let selectedFiles = [];
            
            // Click on upload area to trigger file input
            uploadArea.addEventListener('click', function() {
                fileInput.click();
            });
            
            // Handle file selection
            fileInput.addEventListener('change', function(e) {
                selectedFiles = Array.from(e.target.files);
                displayPreview(selectedFiles);
            });
            
            // Drag and drop functionality
            uploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                uploadArea.classList.add('border-primary');
            });
            
            uploadArea.addEventListener('dragleave', function() {
                uploadArea.classList.remove('border-primary');
            });
            
            uploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                uploadArea.classList.remove('border-primary');
                
                if (e.dataTransfer.files.length) {
                    selectedFiles = Array.from(e.dataTransfer.files);
                    displayPreview(selectedFiles);
                }
            });
            
            // Display preview of selected files
            function displayPreview(files) {
                previewGallery.innerHTML = '';
                
                if (files.length > 0) {
                    uploadPreview.classList.remove('d-none');
                    
                    files.forEach((file, index) => {
                        if (file.type.startsWith('image/')) {
                            const reader = new FileReader();
                            
                            reader.onload = function(e) {
                                const photoItem = document.createElement('div');
                                photoItem.className = 'photo-item';
                                photoItem.innerHTML = `
                                    <img src="${e.target.result}" alt="Preview">
                                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1" onclick="removeFile(${index})">
                                        <i class="fas fa-times"></i>
                                    </button>
                                `;
                                previewGallery.appendChild(photoItem);
                            };
                            
                            reader.readAsDataURL(file);
                        }
                    });
                } else {
                    uploadPreview.classList.add('d-none');
                }
            }
            
            // Remove file from selection
            window.removeFile = function(index) {
                selectedFiles.splice(index, 1);
                displayPreview(selectedFiles);
                fileInput.value = '';
            };
            
            // Upload button click
            uploadBtn.addEventListener('click', function() {
                if (selectedFiles.length === 0) {
                    alert('Please select at least one photo to upload.');
                    return;
                }
                
                const locationName = document.getElementById('locationName').value.trim();
                if (!locationName) {
                    alert('Please enter a location name.');
                    return;
                }
                
                const locationDescription = document.getElementById('locationDescription').value.trim();
                const locationId = window.currentLocationId || generateLocationId();
                
                // Get existing locations
                const locations = JSON.parse(localStorage.getItem('barangayLocations') || '{}');
                
                // Create or update location
                if (!locations[locationId]) {
                    locations[locationId] = {
                        name: locationName,
                        description: locationDescription,
                        latlng: currentLocation,
                        photos: []
                    };
                }
                
                // Process each selected file
                let processedFiles = 0;
                selectedFiles.forEach(file => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        
                        reader.onload = function(e) {
                            // Add the uploaded photo to the location
                            locations[locationId].photos.push({
                                url: e.target.result,
                                name: file.name,
                                size: file.size,
                                uploaded: new Date().toISOString()
                            });
                            
                            processedFiles++;
                            
                            // When all files are processed
                            if (processedFiles === selectedFiles.length) {
                                // Save to localStorage
                                localStorage.setItem('barangayLocations', JSON.stringify(locations));
                                
                                // Add marker if it's a new location
                                if (!window.currentLocationId) {
                                    addMarkerToMap(locationId, locations[locationId]);
                                } else {
                                    updateMarker(locationId);
                                }
                                
                                // Show success message
                                alert(`Successfully added ${selectedFiles.length} photo(s) to ${locationName}!`);
                                
                                // Close the modal
                                const uploadModal = bootstrap.Modal.getInstance(document.getElementById('uploadModal'));
                                uploadModal.hide();
                                
                                // Reset the form
                                selectedFiles = [];
                                uploadPreview.classList.add('d-none');
                                fileInput.value = '';
                                document.getElementById('locationName').value = '';
                                document.getElementById('locationDescription').value = '';
                                
                                // If we were adding to existing location, refresh the photos modal
                                if (window.currentLocationId) {
                                    showLocationPhotos(locationId);
                                }
                                
                                window.currentLocationId = null;
                            }
                        };
                        
                        reader.readAsDataURL(file);
                    }
                });
            });
        }

        // Generate unique location ID
        function generateLocationId() {
            return 'loc_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }

        // Initialize everything when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize map
            initMap();
            
            // Initialize file upload
            initFileUpload();
            
            // Set initial cursor
            map.getContainer().style.cursor = 'crosshair';
        });
    </script>
</body>
</html>