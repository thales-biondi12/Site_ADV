document.addEventListener('DOMContentLoaded', () => {

  // ── SCROLL REVEAL ──
  const reveals = document.querySelectorAll('.reveal');

  if (reveals.length > 0) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((e, i) => {
        if (e.isIntersecting) {
          setTimeout(() => {
            e.target.classList.add('visible');
          }, i * 80);
        }
      });
    }, { threshold: 0.1 });

    reveals.forEach(el => observer.observe(el));
  }

  // ── FORM AGENDAMENTO ──
  const form = document.getElementById('form-agendamento');
  const msg = document.getElementById('form-msg');

  if (form && msg) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      msg.innerText = "Enviando...";

      const dados = {
        nome: form.nome.value,
        email: form.email.value,
        telefone: form.telefone.value,
        data: form.data.value,
        horario: form.horario.value,
        mensagem: form.mensagem.value
      };

      try {
        const response = await fetch('http://localhost:8000/agendar', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(dados)
        });

        const result = await response.json();

        msg.innerText = result.mensagem;

        if (result.status === 'sucesso') {
          form.reset();
        }

      } catch (error) {
        msg.innerText = "Erro ao enviar. Tente novamente.";
      }
    });
  }

});