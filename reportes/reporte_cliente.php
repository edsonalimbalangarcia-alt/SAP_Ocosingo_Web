<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: reportes/reporte_cliente.php
   PARA QUÉ SIRVE: Genera el PDF de clientes.
   QUÉ APRENDER AQUÍ: Consulta de datos y salida PDF.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();

// BLOQUEAR LA CACHÉ DEL NAVEGADOR 
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
// ----------------------------------------------

if(isset($_SESSION['validada']) && $_SESSION['validada'] == 1 && strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') === 0) {
    // Sesión administrativa válida.
} else {
    header("Location: ../index.html");
    exit(); // Destruye la ejecución para que no abra el PDF
}

// Establecer zona horaria local para la fecha y hora del reporte
date_default_timezone_set('America/Mexico_City');
$fecha_generacion = date('d/m/Y');
$hora_generacion = date('h:i:s A');

// Nombre del firmante que aparecerá al final
$nombre_firmante = 'Administrador';

require "fpdf.php";
require_once '../clases/clientes.php';

class PDF extends FPDF {
    function Header() {
        if(file_exists('logo.jpg')) {
            $this->Image('logo.jpg', 10, 8, 25);
        } elseif(file_exists('../assets/img/logo.png')) {
            $this->Image('../assets/img/logo.png', 10, 8, 20);
        }
        
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, mb_convert_encoding('SAP Ocosingo - Sistema de Agua Potable', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 6, mb_convert_encoding('Ocosingo, Chiapas', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        $this->Ln(15); 
    } 

    function Footer() {
        $this->SetY(-15); 
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, mb_convert_encoding('Página ', 'ISO-8859-1', 'UTF-8') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    } 
} 

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage('L', 'A4'); // Formato Horizontal ('L' - Landscape) para los nuevos campos

$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(36, 75, 107); 
$pdf->Cell(0, 10, mb_convert_encoding('PADRÓN OFICIAL DE CLIENTES', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
$pdf->Ln(5);

$cliente = new clientes();
$result = $cliente->listar();

$pdf->SetFillColor(36, 75, 107); 
$pdf->SetTextColor(255, 255, 255); 
$pdf->SetFont('Arial', 'B', 8);


// --- CÁLCULO PARA CENTRAR LA TABLA ---
// Ancho total de la hoja horizontal A4: 297mm
// Suma de anchos de columnas: 12+45+55+55+30+25+20 = 242mm
// Espacio libre: 297 - 242 = 55mm. Margen izquierdo ideal: 55 / 2 = 27.5mm
$margen_izquierdo = 27.5; 

// --- ENCABEZADOS CENTRADOS ---
$pdf->SetX($margen_izquierdo); // Aplicamos el margen
$pdf->SetFillColor(36, 75, 107); 
$pdf->SetTextColor(255, 255, 255); 
$pdf->SetFont('Arial', 'B', 8);

$pdf->Cell(45, 10, 'Nombre Completo', 1, 0, 'C', true);
$pdf->Cell(55, 10, mb_convert_encoding('Domicilio 1', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell(55, 10, mb_convert_encoding('Domicilio 2', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell(30, 10, mb_convert_encoding('Teléfono', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell(25, 10, 'Fecha Nac.', 1, 0, 'C', true);
$pdf->Cell(20, 10, 'Sexo', 1, 1, 'C', true);

// --- FILAS DE DATOS CENTRADAS ---
$pdf->SetFont('Arial', '', 7); 
$pdf->SetTextColor(0, 0, 0); 

while($row = mysqli_fetch_assoc($result)){
    $pdf->SetX($margen_izquierdo); // REPETIR EL MARGEN EN CADA FILA
    
    $pdf->Cell(45, 8, mb_convert_encoding($row['nom_cli'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L');
    $pdf->Cell(55, 8, mb_convert_encoding($row['dom_cli_1'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L');
    
    $dom2 = !empty($row['dom_cli_2']) ? $row['dom_cli_2'] : 'N/A';
    $pdf->Cell(55, 8, mb_convert_encoding($dom2, 'ISO-8859-1', 'UTF-8'), 1, 0, 'L');
    
    $pdf->Cell(30, 8, $row['tel_cli'], 1, 0, 'C');
    $pdf->Cell(25, 8, $row['fecha_nac'], 1, 0, 'C'); 
    $pdf->Cell(20, 8, mb_convert_encoding($row['sexo'], 'ISO-8859-1', 'UTF-8'), 1, 1, 'C'); 
} 
// ... (código siguiente igual)

$pdf->Ln(10); 

/* SECCIÓN DE INFORMACIÓN Y FIRMA */
$pdf->SetFont('Arial', 'I', 8);
$pdf->Cell(0, 5, mb_convert_encoding('Fecha y hora de emisión: ' . $fecha_generacion . ' a las ' . $hora_generacion, 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

$pdf->Ln(15);

/* Línea de Firma alineada a la derecha */
$pdf->SetX(180); 
$pdf->Cell(70, 0, '', 'T', 1, 'C'); 
$pdf->Ln(2);
$pdf->SetX(180);
$pdf->SetFont('Arial', 'B', 9);
// Muestra únicamente el nombre asignado (Administrador) sin texto extra
$pdf->Cell(70, 5, mb_convert_encoding($nombre_firmante, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

$pdf->Output();
?>
