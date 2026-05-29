const api = axios.create({
    baseURL: 'http://localhost:8000/api/v1', 
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    }
});

// Otomatis pasang token JWT ke setiap request
api.interceptors.request.use(config => {
    const token = localStorage.getItem('jwt_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

function checkAuth() {
    if (localStorage.getItem('jwt_token')) {
        document.getElementById('loginPage').style.display = 'none';
        document.getElementById('dashboardPage').style.display = 'block';
        fetchContainers();
    } else {
        document.getElementById('loginPage').style.display = 'block';
        document.getElementById('dashboardPage').style.display = 'none';
    }
}

// Proses Login
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const res = await api.post('/login', {
            email: document.getElementById('email').value,
            password: document.getElementById('password').value
        });
        localStorage.setItem('jwt_token', res.data.authorization.token);
        alert('Login Sukses!');
        checkAuth();
    } catch (err) {
        alert('Login Gagal, cek email dan password.');
    }
});

function logout() {
    localStorage.removeItem('jwt_token');
    checkAuth();
}

// Ambil Data via Gateway
async function fetchContainers(query = '') {
    try {
        const response = await api.get(`/gateway/containers${query}`);
        const data = response.data;
        
        let totalWeight = 0;
        let html = '';

        data.forEach(item => {
            totalWeight += parseFloat(item.weight_kg);
            const badgeStatus = item.status === 'Active' ? 'bg-success' : 'bg-secondary';
            html += `
                <div class="col-md-6 mb-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title text-primary fw-bold">${item.container_id}</h5>
                            <ul class="list-unstyled mb-3">
                                <li><strong>Tipe:</strong> ${item.waste_type}</li>
                                <li><strong>Berat:</strong> ${item.weight_kg} Kg</li>
                                <li><strong>Status:</strong> <span class="badge ${badgeStatus}">${item.status}</span></li>
                            </ul>
                            <div class="d-flex justify-content-between">
                                <div>
                                    ${item.status === 'Active' ? `<button onclick="archiveContainer('${item.container_id}')" class="btn btn-warning btn-sm">Archive</button>` : ''}
                                    <button onclick="deleteContainer('${item.container_id}')" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </div>
                                <button onclick="cekLogs('${item.container_id}')" class="btn btn-info btn-sm text-white">Cek Logs</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        document.getElementById('containerList').innerHTML = html;
        document.getElementById('totalMuatan').innerText = totalWeight;
    } catch (error) {
        console.error("Gagal memuat data", error);
    }
}

// Tambah Data via Gateway (Admin Only)
document.getElementById('containerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const payload = {
        container_id: document.getElementById('container_id').value,
        waste_type: document.getElementById('waste_type').value,
        weight_kg: document.getElementById('weight_kg').value
    };

    try {
        await api.post('/gateway/containers', payload);
        alert('Berhasil ditambah!');
        fetchContainers(); 
        this.reset();
    } catch (error) {
        if (error.response && error.response.status === 403) {
            alert('403 Forbidden: Hanya Admin yang boleh menambah data.');
        } else {
            alert('Gagal menyimpan data atau validasi gagal.');
        }
    }
});

async function archiveContainer(id) {
    if (confirm(`Arsipkan ${id}?`)) {
        try {
            await api.patch(`/gateway/containers/${id}/archive`);
            fetchContainers(); 
        } catch (error) {
            if (error.response?.status === 403) alert('403 Forbidden: Hanya Admin.');
        }
    }
}

async function deleteContainer(id) {
    if (confirm(`Hapus ${id}?`)) {
        try {
            await api.delete(`/gateway/containers/${id}`);
            fetchContainers();
        } catch (error) {
            if (error.response?.status === 403) alert('403 Forbidden: Hanya Admin.');
        }
    }
}

async function cekLogs(id) {
    try {
        const response = await api.get(`/gateway/containers/${id}/logs`);
        let msg = `LOGS UNTUK ${id}:\n\n`;
        response.data.forEach(log => {
            msg += `- [${new Date(log.created_at).toLocaleString()}] ${log.location}: ${log.description}\n`;
        });
        alert(msg);
    } catch (error) {
        alert('Gagal memuat log');
    }
}

checkAuth();