<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Masuk & Absensi Karyawan</title>
    <script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; background: #e5e7eb; margin-top: 50px; }
        .box { background: white; padding: 25px; display: inline-block; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 450px; }
        video { display: none; margin: 15px auto; background: #000; border-radius: 4px; }
        input, select, button { display: block; width: 90%; margin: 10px auto; padding: 10px; }
        #area-absen { display: none; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Sistem Absensi Karyawan</h2>
        
        <div id="area-login">
            <input type="text" id="username" placeholder="Username">
            <input type="password" id="password" placeholder="Password">
            <button id="btn-login">Verifikasi Kredensial</button>
            <a href="daftar.php">Belum terdaftar? Klik disini</a>
        </div>

        <div id="area-absen">
            <h3 id="welcome-msg">Halo, Silahkan Absen</h3>
            <select id="status-absen">
                <option value="Masuk">Absen Masuk</option>
                <option value="Pulang">Absen Pulang</option>
            </select>
            <video id="webcam" width="400" height="300" autoplay muted></video>
            <p id="status-text">Memuat sistem validasi perangkat...</p>
            <button id="btn-submit-absen" disabled>Verifikasi Wajah & Lokasi</button>
        </div>
    </div>

    <script>
        let loggedInUserId = null;
        let savedFaceDescriptor = null;
        let userLocation = { lat: null, lng: null };

        const video = document.getElementById('webcam');
        const btnLogin = document.getElementById('btn-login');
        const btnSubmitAbsen = document.getElementById('btn-submit-absen');
        const statusText = document.getElementById('status-text');

        // 1. Aksi Login Kredensial
        btnLogin.addEventListener('click', async () => {
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const response = await fetch('api/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, password })
            });

            const result = await response.json();
            if (result.status === 'success') {
                loggedInUserId = result.user_id;
                
                // --- PERBAIKAN FLOAT32ARRAY ---
                let rawDescriptor = result.face_descriptor;
                    if (typeof rawDescriptor === 'string') {
                        rawDescriptor = JSON.parse(rawDescriptor);
                    }
                    const descriptorArray = Object.values(rawDescriptor).map(Number);
                    savedFaceDescriptor = Float32Array.from(descriptorArray);               
                document.getElementById('welcome-msg').innerText = `Selamat Datang, ${username}`;
                document.getElementById('area-login').style.display = 'none';
                document.getElementById('area-absen').style.display = 'block';
                
                initiateDeviceValidation();
            } else {
                alert(result.message);
            }
        });

        // 2. Validasi Perangkat (Muat Model AI & Tangkap GPS)
        async function initiateDeviceValidation() {
            statusText.innerText = "Memvalidasi lokasi (GPS)...";
            
            // Tangkap koordinat lokasi menggunakan HTML5 Geolocation
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(async (position) => {
                    userLocation.lat = position.coords.latitude;
                    userLocation.lng = position.coords.longitude;
                    
                    statusText.innerText = "Lokasi terdeteksi. Membuka kamera...";
                    
                    // Muat library face-api
                    await faceapi.nets.tinyFaceDetector.loadFromUri('./models');
                    await faceapi.nets.faceLandmark68Net.loadFromUri('./models');
                    await faceapi.nets.faceRecognitionNet.loadFromUri('./models');
                    
                    startCamera();
                }, (error) => {
                    statusText.innerText = "Absen Gagal: Akses lokasi ditolak perangkat atau tidak aktif.";
                });
            } else {
                statusText.innerText = "Absen Gagal: Browser tidak mendukung pelacakan lokasi.";
            }
        }

        function startCamera() {
            navigator.mediaDevices.getUserMedia({ video: {} })
                .then(stream => {
                    video.style.display = 'block';
                    video.srcObject = stream;
                    statusText.innerText = "Silahkan menghadap kamera dan klik verifikasi.";
                    btnSubmitAbsen.disabled = false;
                });
        }

        // 3. Tombol Eksekusi Validasi Wajah Akhir & Kirim Absensi
        btnSubmitAbsen.addEventListener('click', async () => {
            statusText.innerText = "Mencocokkan karakteristik wajah...";
            
            const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!detection) {
                statusText.innerText = "Wajah tidak terdeteksi oleh kamera. Silahkan atur posisi.";
                return;
            }

            // Bandingkan descriptor wajah baru dengan wajah referensi yang didapat saat login
            const faceMatcher = new faceapi.FaceMatcher(savedFaceDescriptor, 0.6); // Toleransi jarak (threshold) maksimal 0.6
            const match = faceMatcher.findBestMatch(detection.descriptor);

            // Jika hasil peninjauan kecocokan berstatus valid (tidak bertuliskan 'unknown')
            if (match.label !== 'unknown') {
                statusText.innerText = "Wajah cocok! Mengirim rekaman kehadiran...";
                
                const status = document.getElementById('status-absen').value;

                // Kirim koordinat GPS dan status kehadiran ke Backend PHP
                const res = await fetch('api/absen.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        user_id: loggedInUserId,
                        latitude: userLocation.lat.toString(),
                        longitude: userLocation.lng.toString(),
                        status: status
                    })
                });

                const finalResult = await res.json();
                alert(finalResult.message);
                if(finalResult.status === 'success') {
                    window.location.reload();
                }
            } else {
                statusText.innerText = "Validasi Gagal: Karakteristik wajah tidak cocok.";
                alert("Wajah tidak dikenali! Absen ditolak.");
            }
        });
    </script>
</body>
</html>