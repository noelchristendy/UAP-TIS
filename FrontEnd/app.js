// Konfigurasi dasar API
const api = axios.create({
    baseURL: 'http://localhost:8000/api', // Sesuaikan URL dengan artisan serve Anda
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    }
});

// Render List & Kalkulasi
async function fetchContainers(query = '') {
    try {
        const response = await api.get(`/containers${query}`);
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
        console.error("Gagal memuat data:", error);
    }
}

// Fitur Filter
function applyFilter() {
    const type = document.getElementById('filter_type').value;
    const minWeight = document.getElementById('filter_min_weight').value;
    let query = '/search?';
    
    if(type) query += `type=${type}&`;
    if(minWeight) query += `min_weight=${minWeight}`;

    fetchContainers(query);
}

// Submit Form
document.getElementById('containerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Clear previous errors
    document.getElementById('err_container_id').innerText = '';
    document.getElementById('err_weight_kg').innerText = '';

    const payload = {
        container_id: document.getElementById('container_id').value,
        waste_type: document.getElementById('waste_type').value,
        weight_kg: document.getElementById('weight_kg').value
    };

    try {
        const res = await api.post('/containers', payload);
        alert('Berhasil ditambah!');
        fetchContainers(); 
        this.reset();
    } catch (error) {
        if (error.response && error.response.status === 422) {
            const errors = error.response.data.errors;
            if (errors.container_id) document.getElementById('err_container_id').innerText = errors.container_id[0];
            if (errors.weight_kg) document.getElementById('err_weight_kg').innerText = errors.weight_kg[0];
        } else {
            alert('Gagal menyimpan data.');
            console.error(error);
        }
    }
});

// Update Patch
async function archiveContainer(id) {
    if (confirm(`Yakin ingin mengarsipkan kontainer ${id}?`)) {
        try {
            await api.patch(`/containers/${id}/archive`);
            fetchContainers(); 
        } catch (error) {
            alert('Gagal mengarsipkan data.');
        }
    }
}

// Delete Data
async function deleteContainer(id) {
    if (confirm(`Peringatan! Yakin ingin menghapus kontainer ${id} secara permanen?`)) {
        try {
            await api.delete(`/containers/${id}`);
            fetchContainers();
        } catch (error) {
            alert('Gagal menghapus data.');
        }
    }
}

// Fitur Tambahan Cek Logs
async function cekLogs(id) {
    try {
        const response = await api.get(`/containers/${id}/logs`);
        const logs = response.data;
        let msg = `LOGS UNTUK ${id}:\n\n`;
        logs.forEach(log => {
            msg += `- [${log.timestamp}] ${log.location}: ${log.description}\n`;
        });
        alert(msg);
    } catch (error) {
        alert('Gagal memuat log');
    }
}

// Init fetch
fetchContainers();