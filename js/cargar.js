
document.getElementById('uploadButton').addEventListener('click', function() {
    const password = prompt("Por favor, introduce la contraseña:");
    if (password === "1234") { // Cambia "tu_contraseña" por la contraseña que deseas
        document.getElementById('fileInput').click();
    } else {
        alert("Contraseña incorrecta. Inténtalo de nuevo.");
    }
});

document.getElementById('fileInput').addEventListener('change', function(event) {
    const file = event.target.files[0];
    if (file) {
        const fileURL = URL.createObjectURL(file); // Crea una URL para el archivo
        const pdfViewer = document.getElementById('pdfViewer');
        pdfViewer.src = fileURL; // Asigna la URL al iframe
        pdfViewer.style.display = 'block'; // Muestra el iframe
        alert("PDF cargado: " + file.name);
    }
});
