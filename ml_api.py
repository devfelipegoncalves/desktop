from flask import Flask, request, jsonify

app = Flask(__name__)

# NOTA: Em um aplicativo real, o modelo treinado (ex: modelo.pkl)
# seria carregado aqui:
# import joblib
# modelo_prioridade = joblib.load('modelo_prioridade.pkl')
# modelo_equipe = joblib.load('modelo_equipe.pkl')

@app.route('/predict', methods=['POST'])
def predict():
    dados = request.get_json(silent=True)
    
    if not dados:
        return jsonify({"error": "Nenhum dado JSON recebido"}), 400

    titulo = dados.get('titulo', '')
    descricao = dados.get('descricao', '')
    cliente_id = dados.get('cliente_id')
    produto_id = dados.get('produto_id')

    # ==========================================================
    # Lógica de Previsão de ML (Simulação)
    # ==========================================================
    
    prioridade_prevista = 'media'
    equipe_sugerida_id = 1 # Equipe ID 1 (Ex: Suporte Geral)
    confianca = 0.75

    # Simulação: Se o texto contiver palavras-chave críticas
    texto_combinado = (titulo + " " + descricao).lower()
    if 'bloqueado' in texto_combinado or 'parado' in texto_combinado or 'travando' in texto_combinado:
        prioridade_prevista = 'alta'
        confianca = 0.85
    
    # Simulação: Atribuição por ID de Produto/Cliente
    if produto_id == 2: # Ex: Produto "Servidor Crítico"
        equipe_sugerida_id = 3 # Equipe ID 3 (Ex: Infraestrutura)
    elif cliente_id == 5: # Ex: Cliente VIP
        prioridade_prevista = 'critica'
        equipe_sugerida_id = 2 # Equipe ID 2 (Ex: Suporte Nível 2)


    # ==========================================================
    
    # Retorna o JSON com a previsão
    return jsonify({
        'prioridade': prioridade_prevista,
        'equipe_sugerida_id': equipe_sugerida_id,
        'confianca': confianca 
    })

if __name__ == '__main__':
    # Execute o servidor Flask na porta 5000
    app.run(debug=True, port=5000)