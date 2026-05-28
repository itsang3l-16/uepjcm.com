  // Funciones JavaScript para manejar la edición
  document.querySelectorAll('.btn-primary').forEach(button => {
    button.addEventListener('click', function() {
      const cardBody = button.closest('.card-body');
      const textElement = cardBody.querySelector('.card-text');
      const textarea = cardBody.querySelector('textarea');
      const saveButton = cardBody.querySelector('.btn-secondary');

      // Mostrar el textarea y el botón de guardar
      textarea.style.display = 'block';
      saveButton.style.display = 'block';

      // Ocultar el texto actual y el botón de editar
      textElement.style.display = 'none';
      button.style.display = 'none';

      // Guardar el nuevo contenido
      saveButton.addEventListener('click', function() {
        textElement.textContent = textarea.value; // Actualizar el texto
        textarea.style.display = 'none'; // Ocultar el textarea
        saveButton.style.display = 'none'; // Ocultar el botón de guardar
        textElement.style.display = 'block'; // Mostrar el texto actualizado
        button.style.display = 'block'; // Mostrar el botón de editar
      });
    });
  });


  // Temporizador de sesión basado en inactividad.
  const inactivityTimeout = 300; // 5 minutos en segundos
  const warningTime = 60; // Mostrar advertencia 60 segundos antes de expirar
  const warningDisplay = document.getElementById('timeout-warning');
  let timeLeft = inactivityTimeout;
  let timerInterval;

  function resetTimer() {
    timeLeft = inactivityTimeout;
    warningDisplay.style.display = 'none';
  }

  function updateTimer() {
    if (timeLeft <= 0) {
      clearInterval(timerInterval);
      return;
    }

    timeLeft--;
    
    // Mostrar la advertencia cuando queden menos de 60 segundos.
    if (timeLeft <= warningTime) {
      warningDisplay.style.display = 'block';
    }
  }

  // Iniciar el temporizador al cargar la página si el usuario está logueado.
  // La variable PHP se inserta en el JS para decidir si ejecutar el código.
  const isUserLoggedIn = <?php echo json_encode($is_logged_in); ?>;
  if (isUserLoggedIn) {
    timerInterval = setInterval(updateTimer, 1000);

    // Reiniciar el temporizador ante la actividad del usuario.
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(eventType => {
      document.addEventListener(eventType, resetTimer, true);
    });
  }
