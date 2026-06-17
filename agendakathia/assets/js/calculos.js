/**
 * ==========================================================================
 * agendakathia - Motor de Cálculo de Horários Práticos
 * ==========================================================================
 * Este script automatiza o cálculo do horário de término do atendimento,
 * replicando a lógica matemática que funcionava na planilha original.
 */

document.addEventListener("DOMContentLoaded", function() {
    // Captura os elementos do formulário de solicitação
    const campoHoraInicial = document.getElementById("horario_inicial");
    const campoServico     = document.getElementById("servico_id");
    const campoPrevisao    = document.getElementById("previsao_termino");

    // Verifica se os campos existem na página atual antes de rodar a lógica
    if (campoHoraInicial && campoServico && campoPrevisao) {
        
        /**
         * Executa o cálculo matemático com base nos inputs do aluno
         */
        function calcularPrevisaoTermino() {
            const horaInicialValue = campoHoraInicial.value; // Formato "HH:MM"
            const opcaoSelecionada = campoServico.options[campoServico.selectedIndex];
            
            // Se o aluno ainda não preencheu o horário ou não escolheu o serviço, limpa a previsão e para
            if (!horaInicialValue || !opcaoSelecionada || !opcaoSelecionada.dataset.tempo) {
                campoPrevisao.value = "";
                return;
            }

            // Captura o tempo estimado guardado no atributo 'data-tempo' (Formato "HH:MM")
            const tempoServico = opcaoSelecionada.dataset.tempo;
            
            // Separa horas e minutos do Horário Inicial e converte para números
            const [hIni, mIni] = horaInicialValue.split(":").map(Number);
            
            // Separa horas e minutos do Tempo de Duração do Serviço e converte para números
            const [hSer, mSer] = tempoServico.split(":").map(Number);

            // Converte tudo para minutos absolutos para fazer a soma matemática exata
            let minutosIniciais = (hIni * 60) + mIni;
            let minutosServico  = (hSer * 60) + mSer;
            let totalMinutos    = minutosIniciais + minutosServico;

            // Transforma o total de minutos de volta para o formato de relógio (Horas e Minutos)
            let hFim = Math.floor(totalMinutos / 60) % 24; // O '% 24' evita estouro se passar de meia-noite
            let mFim = totalMinutos % 60;

            // Formata com zero à esquerda (Ex: transforma "9:5" em "09:05")
            const horaFormatada = String(hFim).padStart(2, '0');
            const minutoFormatado = String(mFim).padStart(2, '0');

            // Injeta o resultado final no campo "Previsão de Término"
            campoPrevisao.value = `${horaFormatada}:${minutoFormatado}`;
        }

        // Adiciona "escutadores de eventos" para calcular sempre que o aluno mexer nos campos
        campoHoraInicial.addEventListener("change", calcularPrevisaoTermino);
        campoServico.addEventListener("change", calcularPrevisaoTermino);
        
        // Executa uma vez no carregamento caso os campos já venham preenchidos pelo navegador
        if (campoHoraInicial.value && campoServico.value) {
            calcularPrevisaoTermino();
        }
    }
});