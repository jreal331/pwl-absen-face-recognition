<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendaftaran Karyawan Baru</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; background: #f3f4f6; margin-top: 50px; }
        .container { background: white; padding: 20px; display: inline-block; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        video { display: block; margin: 10px auto; background: #000; border-radius: 4px; }
        input, button { display: block; width: 90%; margin: 10px auto; padding: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Registrasi Akun & Wajah</h2>
        <input type="text" id="username" placeholder="Username">
        <input type="password" id="password" placeholder="Password">
        <video id="webcam" width="400" height="300" autoplay muted></video>
        <p id="status-text">Memuat model AI kamera...</p>
        <button id="btn-daftar" disabled>Daftar & Rekam Wajah</button>
        <a href="index.php">Sudah punya akun? Login/Absen</a>
    </div>

     <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>

    <script>
        const video = document.getElementById('webcam');
        const btnDaftar = document.getElementById('btn-daftar');
        const statusText = document.getElementById('status-text');

        Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri('./models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('./models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('./models')
        ]).then(startCamera);

        function startCamera() {
            navigator.mediaDevices.getUserMedia({ video: {} })
                .then(stream => {
                    video.srcObject = stream;
                    statusText.innerText = "Kamera siap. Posisikan wajah Anda di depan kamera.";
                    btnDaftar.disabled = false;
                })
                .catch(err => {
                    statusText.innerText = "Gagal mengakses kamera: " + err;
                });
        }

        btnDaftar.addEventListener('click', async () => {
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;

            if(!username || !password) {
                alert("Isi username dan password terlebih dahulu!");
                return;
            }

            statusText.innerText = "Menganalisis wajah... mohon diam sebentar.";
            
            // Deteksi fitur wajah tunggal dari frame video saat tombol ditekan
            const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!detection) {
                statusText.innerText = "Wajah tidak terdeteksi. Coba posisikan ulang atau perbaiki pencahayaan.";
                return;
            }

            // Dapatkan array fitur wajah (128 angka numerik)
            const faceDescriptor = Array.from(detection.descriptor);

            // Kirim data ke backend API
            const response = await fetch('api/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, password, face_descriptor: faceDescriptor })
            });

            const result = await response.json();
            alert(result.message);
            if(result.status === 'success') {
                window.location.href = 'index.php';
            }
        });
    </script>
</body>
</html>