// Sistema de Favoritos - Versão Corrigida
class FavoritosSystem {
    constructor() {
        this.API_URL = 'backend/favoritos_api.php';
        this.favoritos = new Set();
        this.isInitialized = false;
        this.currentUser = null;
        this.init();
    }

    async init() {
        try {
            await this.loadUserData();
            await this.loadFavoritos();
            this.setupEventListeners();
            this.updateUI();
            this.isInitialized = true;
            console.log('Sistema de favoritos inicializado com sucesso');
        } catch (error) {
            console.error('Erro ao inicializar sistema de favoritos:', error);
        }
    }

    async loadUserData() {
        try {
            // Tenta carregar dados do localStorage primeiro
            const userData = localStorage.getItem('userData');
            if (userData) {
                const user = JSON.parse(userData);
                const parsedId = parseInt(user.id);
                if (parsedId) {
                    this.currentUser = {
                        id: parsedId,
                        nome: user.nome,
                        email: user.email
                    };
                    console.log('Usuário carregado do localStorage:', this.currentUser);
                    return;
                }
            }

            // Fallback: busca do backend usando sessão
            const resp = await fetch('backend/get_user_data.php', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (resp.ok) {
                const data = await resp.json();
                const backendId = parseInt(data.id);
                if (backendId) {
                    this.currentUser = { id: backendId, nome: data.nome, email: data.email };
                    try { localStorage.setItem('userData', JSON.stringify(this.currentUser)); } catch (_) {}
                    console.log('Usuário carregado do backend:', this.currentUser);
                    return;
                }
            }
            throw new Error('Usuário não autenticado');
        } catch (error) {
            console.error('Erro ao carregar dados do usuário:', error);
            this.currentUser = null;
        }
    }

    async loadFavoritos() {
        if (!this.currentUser || !this.currentUser.id) {
            console.error('Usuário não está definido');
            return;
        }

        try {
            const response = await fetch(`${this.API_URL}?action=listar&usuario_id=${this.currentUser.id}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success && data.data && data.data.favoritos) {
                this.favoritos.clear();
                data.data.favoritos.forEach(fav => {
                    this.favoritos.add(fav.id_produto.toString());
                });
                console.log('Favoritos carregados:', this.favoritos);
            } else {
                console.log('Nenhum favorito encontrado ou erro na resposta:', data);
            }
        } catch (error) {
            console.error('Erro ao carregar favoritos:', error);
            // Se falhar, carrega do localStorage como fallback
            this.loadFavoritosFromStorage();
        }
    }

    loadFavoritosFromStorage() {
        try {
            const favoritosStorage = localStorage.getItem('favoritos');
            if (favoritosStorage) {
                const favs = JSON.parse(favoritosStorage);
                this.favoritos = new Set(favs);
                console.log('Favoritos carregados do localStorage:', this.favoritos);
            }
        } catch (error) {
            console.error('Erro ao carregar favoritos do localStorage:', error);
        }
    }

    setupEventListeners() {
        // Event delegation para botões de favorito - Suporta ambas as classes
        document.addEventListener('click', (event) => {
            const favoriteBtn = event.target.closest('.btn-favorite, .favorite-btn');
            if (favoriteBtn) {
                event.preventDefault();
                this.handleFavoriteClick(favoriteBtn);
            }
        });

        // Listener para mudanças no localStorage (sincronização entre abas)
        window.addEventListener('storage', (event) => {
            if (event.key === 'favoritos') {
                this.loadFavoritosFromStorage();
                this.updateUI();
            }
        });
    }

    async handleFavoriteClick(button) {
        if (!this.isInitialized) {
            console.warn('Sistema ainda não foi inicializado');
            return;
        }

        if (!this.currentUser || !this.currentUser.id) {
            try {
                await this.loadUserData();
            } catch (_) {}
        }

        const productCard = button.closest('.product-card');
        if (!productCard) {
            console.error('Card do produto não encontrado');
            return;
        }

        const productId = this.getProductId(productCard);
        if (!productId) {
            console.error('ID do produto não encontrado');
            return;
        }

        try {
            // Adiciona feedback visual imediato
            button.disabled = true;
            button.style.opacity = '0.6';

            // Evita cliques múltiplos durante o processamento
            if (button.classList.contains('processing')) return;
            button.classList.add('processing');

            if (this.isFavorite(productId)) {
                await this.removerFavorito(productId);
            } else {
                await this.adicionarFavorito(productCard);
            }

            this.updateUI();
        } catch (error) {
            console.error('Erro ao processar favorito:', error);
            const msg = (error && error.message) ? error.message : 'Erro ao processar favorito. Tente novamente.';
            this.showNotification(msg, 'error');
        } finally {
            // Remove feedback visual
            button.disabled = false;
            button.style.opacity = '1';
            button.classList.remove('processing');
        }
    }

    getProductId(productCard) {
        // Tenta diferentes métodos para obter o ID
        let productId = productCard.getAttribute('data-product-id');
        
        if (!productId) {
            // Tenta buscar em elementos filhos
            const productIdElement = productCard.querySelector('[data-product-id]');
            if (productIdElement) {
                productId = productIdElement.getAttribute('data-product-id');
            }
        }

        if (!productId) {
            // Busca pelo índice baseado na posição do card
            const allCards = document.querySelectorAll('.product-card');
            const cardIndex = Array.from(allCards).indexOf(productCard);
            productId = (cardIndex + 1).toString(); // ID baseado na posição (1-indexed)
        }

        return productId;
    }

    getProductData(productCard) {
        const productId = this.getProductId(productCard);
        const titleElement = productCard.querySelector('.product-title');
        const priceElement = productCard.querySelector('.product-price');
        const imageElement = productCard.querySelector('.product-image img');
        const descriptionElement = productCard.querySelector('.product-description');

        // Extrai preço numérico
        let preco = 0;
        if (priceElement) {
            const precoText = priceElement.textContent.replace(/[^\d,]/g, '').replace(',', '.');
            preco = parseFloat(precoText) || 0;
        }

        return {
            id: parseInt(productId),
            nome: titleElement ? titleElement.textContent.trim() : 'Produto sem nome',
            preco: preco,
            imagem: imageElement ? imageElement.src : '',
            descricao: descriptionElement ? descriptionElement.textContent.trim() : '',
            categoria: 'camisas'
        };
    }

    async adicionarFavorito(productCard) {

        const productData = this.getProductData(productCard);

        // Validação dos dados
        if (!productData.id || !productData.nome) {
            throw new Error('Dados do produto são inválidos');
        }

        // ID do usuário pode vir da sessão no backend

        // Monta o payload (usuario_id será validado no backend via sessão)
        const payload = {
            usuario_id: (this.currentUser && this.currentUser.id) ? this.currentUser.id : undefined,
            usuario_email: (this.currentUser && this.currentUser.email) ? this.currentUser.email : undefined,
            produto_id: productData.id,
            produto_nome: productData.nome,
            produto_preco: productData.preco,
            produto_imagem: productData.imagem,
            produto_categoria: productData.categoria,
            produto_descricao: productData.descricao
        };

        console.log('🔍 Enviando para API:', payload);

        const response = await fetch(`${this.API_URL}?action=adicionar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
            , credentials: 'same-origin'
        });

        const data = await response.json();
        if (!data.success) {
            throw new Error(data.error || 'Erro ao adicionar favorito');
        }

        // Atualiza favoritos localmente
        this.favoritos.add(productData.id.toString());
        this.saveFavoritosToStorage();
        this.showNotification('Produto adicionado aos favoritos!', 'success');
        console.log('Favorito adicionado com sucesso');
    }

    async removerFavorito(productId) {

        const numericProductId = parseInt(productId);
        if (!numericProductId) {
            throw new Error('ID do produto é inválido');
        }

        try {
            const url = `${this.API_URL}?action=remover&produto_id=${numericProductId}` + ((this.currentUser && this.currentUser.id) ? `&usuario_id=${this.currentUser.id}` : '');
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.favoritos.delete(productId.toString());
                this.saveFavoritosToStorage();
                this.showNotification('Produto removido dos favoritos!', 'success');
                console.log('Favorito removido com sucesso');
            } else {
                throw new Error(data.error || 'Erro desconhecido ao remover favorito');
            }
        } catch (error) {
            console.error('Erro na requisição de remover favorito:', error);
            // Remove do localStorage como fallback
            this.favoritos.delete(productId.toString());
            this.saveFavoritosToStorage();
            this.showNotification('Produto removido dos favoritos (offline)!', 'warning');
        }
    }

    saveFavoritosToStorage() {
        try {
            localStorage.setItem('favoritos', JSON.stringify([...this.favoritos]));
        } catch (error) {
            console.error('Erro ao salvar favoritos no localStorage:', error);
        }
    }

    isFavorite(productId) {
        return this.favoritos.has(productId.toString());
    }

    updateUI() {
        // Atualiza ícones dos botões de favorito - Suporta ambas as classes
        const favoriteButtons = document.querySelectorAll('.btn-favorite, .favorite-btn');
        favoriteButtons.forEach(button => {
            const productCard = button.closest('.product-card');
            if (productCard) {
                const productId = this.getProductId(productCard);
                if (productId) {
                    this.updateFavoriteButton(button, this.isFavorite(productId));
                }
            }
        });

        // Atualiza contador de favoritos
        this.updateFavoriteCount();
    }

    updateFavoriteButton(button, isFavorite) {
        const icon = button.querySelector('i');
        if (icon) {
            if (isFavorite) {
                icon.className = 'mdi mdi-heart';
                button.style.color = '#ff6b00';
                button.classList.add('active');
            } else {
                icon.className = 'mdi mdi-heart-outline';
                button.style.color = '';
                button.classList.remove('active');
            }
        }
    }

    updateFavoriteCount() {
        const badge = document.getElementById('favoritesBadge');
        if (badge) {
            badge.textContent = this.favoritos.size;
            badge.style.display = this.favoritos.size > 0 ? 'flex' : 'none';
        }
    }

    showNotification(message, type = 'info') {
        // Cria notificação simples
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            animation: slideIn 0.3s ease-out;
        `;

        // Define cor baseada no tipo
        switch (type) {
            case 'success':
                notification.style.backgroundColor = '#28a745';
                break;
            case 'error':
                notification.style.backgroundColor = '#dc3545';
                break;
            case 'warning':
                notification.style.backgroundColor = '#ffc107';
                notification.style.color = '#000';
                break;
            default:
                notification.style.backgroundColor = '#007bff';
        }

        document.body.appendChild(notification);

        // Remove após 3 segundos
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }

    // Métodos públicos para uso externo
    getFavoritos() {
        return [...this.favoritos];
    }

    getTotalFavoritos() {
        return this.favoritos.size;
    }

    async limparTodosFavoritos() {
        if (!this.currentUser) {
            throw new Error('Usuário não está logado');
        }

        try {
            const response = await fetch(`${this.API_URL}?action=limpar&usuario_id=${this.currentUser.id}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.favoritos.clear();
                this.saveFavoritosToStorage();
                this.updateUI();
                this.showNotification('Todos os favoritos foram removidos!', 'success');
            } else {
                throw new Error(data.error || 'Erro ao limpar favoritos');
            }
        } catch (error) {
            console.error('Erro ao limpar favoritos:', error);
            // Limpa localStorage como fallback
            this.favoritos.clear();
            this.saveFavoritosToStorage();
            this.updateUI();
            this.showNotification('Favoritos limpos (offline)!', 'warning');
        }
    }
}

// Adiciona estilos CSS para animações
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }

    .btn-favorite {
        transition: all 0.3s ease;
    }

    .btn-favorite:hover {
        transform: scale(1.1);
    }

    .btn-favorite.active {
        color: #ff6b00 !important;
    }

    .notification {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        border-radius: 8px;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
`;
document.head.appendChild(style);

// Inicializa o sistema quando o DOM estiver carregado - Garante instância única
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.favoritosSystem) {
            window.favoritosSystem = new FavoritosSystem();
        }
    });
} else {
    if (!window.favoritosSystem) {
        window.favoritosSystem = new FavoritosSystem();
    }
}

// Exporta para uso global
window.FavoritosSystem = FavoritosSystem;
