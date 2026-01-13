class PatientSearch {
    constructor() {
        this.searchInput = document.getElementById('paciente-search');
        this.hiddenInput = document.getElementById('paciente');
        this.resultsContainer = document.getElementById('search-results');
        this.selectedContainer = document.getElementById('selected-patient');
        this.patientName = document.getElementById('patient-name');
        this.clearButton = document.getElementById('clear-patient');
        
        if (this.searchInput) {
            this.init();
        }
    }
    
    init() {
        this.searchInput.addEventListener('input', this.debounce(this.handleSearch.bind(this), 500));
        this.searchInput.addEventListener('focus', this.handleFocus.bind(this));
        
        if (this.clearButton) {
            this.clearButton.addEventListener('click', this.clearSelection.bind(this));
        }
        
        document.addEventListener('click', this.handleClickOutside.bind(this));
        
        console.log('PatientSearch inicializado');
    }
    
    async handleSearch(event) {
        const query = event.target.value.trim();
        console.log('Buscando:', query);
        
        if (query.length < 3) {
            this.hideResults();
            return;
        }
        
        await this.searchPatients(query);
    }
    
    async searchPatients(query) {
        this.showLoading();
        
        try {
            const url = `includes/search_patients.php?q=${encodeURIComponent(query)}`;
            console.log('Fazendo requisição para:', url);
            
            const response = await fetch(url);
            
            console.log('Status da resposta:', response.status);
            console.log('Content-Type:', response.headers.get('content-type'));
            
            const responseText = await response.text();
            console.log('Resposta bruta:', responseText);
            
            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status} - ${response.statusText}`);
            }
            
            let patients;
            try {
                patients = JSON.parse(responseText);
            } catch (jsonError) {
                console.error('Erro ao parsear JSON:', jsonError);
                console.error('Resposta que falhou:', responseText);
                throw new Error('Resposta inválida do servidor - não é JSON');
            }
            
            console.log('Pacientes encontrados:', patients);
            this.displayResults(patients);
            
        } catch (error) {
            console.error('Erro na busca:', error);
            this.showError('Erro ao buscar pacientes: ' + error.message);
        }
    }
    
    displayResults(patients) {
        this.resultsContainer.innerHTML = '';
        
        if (!patients || patients.length === 0) {
            this.resultsContainer.innerHTML = '<div class="no-results">Nenhum paciente encontrado</div>';
            this.showResults();
            return;
        }
        
        if (patients.error) {
            this.showError(patients.error);
            return;
        }
        
        patients.forEach(patient => {
            const item = document.createElement('div');
            item.className = 'search-result-item';
            
            let patientInfo = `CPF: ${this.formatCPF(patient.cpf)}`;
            
            if (patient.telefone) {
                patientInfo += ` | Tel: ${this.formatPhone(patient.telefone)}`;
            }
            
            if (patient.dataNascimento) {
                const idade = this.calcularIdade(patient.dataNascimento);
                patientInfo += ` | Idade: ${idade} anos`;
            }
            
            if (patient.endereco) {
                const enderecoResumido = this.resumirEndereco(patient.endereco);
                if (enderecoResumido) {
                    patientInfo += ` | ${enderecoResumido}`;
                }
            }
            
            item.innerHTML = `
                <strong>${this.escapeHtml(patient.nome)}</strong>
                <span class="patient-info">${patientInfo}</span>
            `;
            
            item.addEventListener('click', () => this.selectPatient(patient));
            this.resultsContainer.appendChild(item);
        });
        
        this.showResults();
    }
    
    selectPatient(patient) {
        console.log('Paciente selecionado:', patient);
        this.hiddenInput.value = patient.idPaciente;
        
        let patientText = `${patient.nome} (CPF: ${this.formatCPF(patient.cpf)})`;
        
        if (patient.telefone) {
            patientText += ` - Tel: ${this.formatPhone(patient.telefone)}`;
        }
        
        if (patient.dataNascimento) {
            const idade = this.calcularIdade(patient.dataNascimento);
            patientText += ` - ${idade} anos`;
        }
        
        this.patientName.textContent = patientText;
        this.selectedContainer.style.display = 'block';
        this.searchInput.value = '';
        this.hideResults();
        
        this.validateForm();
    }
    
    clearSelection() {
        this.hiddenInput.value = '';
        this.selectedContainer.style.display = 'none';
        this.patientName.textContent = '';
        this.searchInput.focus();
        this.validateForm();
    }
    
    handleFocus() {
        const query = this.searchInput.value.trim();
        if (query.length >= 3 && this.resultsContainer.children.length > 0) {
            this.showResults();
        }
    }
    
    handleClickOutside(event) {
        if (!this.searchInput.contains(event.target) && !this.resultsContainer.contains(event.target)) {
            this.hideResults();
        }
    }
    
    showLoading() {
        this.resultsContainer.innerHTML = '<div class="loading">Buscando pacientes...</div>';
        this.showResults();
    }
    
    showError(message) {
        this.resultsContainer.innerHTML = `<div class="no-results" style="color: #dc3545;">${message}</div>`;
        this.showResults();
    }
    
    showResults() {
        this.resultsContainer.style.display = 'block';
    }
    
    hideResults() {
        this.resultsContainer.style.display = 'none';
    }
    
    validateForm() {
        const form = document.getElementById('agendamentoForm');
        if (!form) return;
        
        const submitButton = form.querySelector('button[type="submit"]');
        
        if (this.hiddenInput && this.hiddenInput.value) {
            submitButton.disabled = false;
        } else {
            submitButton.disabled = true;
        }
    }
    
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    formatCPF(cpf) {
        if (!cpf) return 'N/A';
        const cleaned = cpf.replace(/\D/g, '');
        if (cleaned.length === 11) {
            return cleaned.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        }
        return cpf;
    }
    
    formatPhone(phone) {
        if (!phone) return 'N/A';
        const cleaned = phone.replace(/\D/g, '');
        
        if (cleaned.length === 11) {
            return cleaned.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
        } else if (cleaned.length === 10) {
            return cleaned.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
        }
        
        return phone;
    }
    
    calcularIdade(dataNascimento) {
        if (!dataNascimento) return 'N/A';
        
        try {
            const nascimento = new Date(dataNascimento);
            const hoje = new Date();
            let idade = hoje.getFullYear() - nascimento.getFullYear();
            
            const mesAtual = hoje.getMonth();
            const mesNascimento = nascimento.getMonth();
            
            if (mesAtual < mesNascimento || 
                (mesAtual === mesNascimento && hoje.getDate() < nascimento.getDate())) {
                idade--;
            }
            
            return idade;
        } catch (error) {
            console.error('Erro ao calcular idade:', error);
            return 'N/A';
        }
    }
    
    resumirEndereco(endereco) {
        if (!endereco) return '';
        
        const partes = endereco.split(',');
        if (partes.length > 0) {
            return partes[0].trim();
        }
        
        return endereco;
    }
    
    escapeHtml(unsafe) {
        if (!unsafe) return 'N/A';
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new PatientSearch();
});