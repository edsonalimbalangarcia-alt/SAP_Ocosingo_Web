<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: reportes/reporte_empleado.php
   PARA QUÉ SIRVE: Genera el PDF de empleados.
   QUÉ APRENDER AQUÍ: Consulta de datos y salida PDF.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

// 1. INICIAR SESIÓN Y CONFIGURAR ZONA HORARIA
session_start();
date_default_timezone_set('America/Mexico_City'); // Zona horaria para Chiapas

// 2. BLOQUEAR LA CACHÉ DEL NAVEGADOR
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// 3. SEGURIDAD ESTRICTA: Si no hay sesión válida, se expulsa a index.html
if(!isset($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header("Location: ../index.html");
    exit(); 
}

// 4. GENERACIÓN DEL PDF
require_once('fpdf.php');
require_once('../clases/empleados.php');

class PDF extends FPDF {
    function Header() {
        // Se unificó el tamaño y posición del logo con los otros reportes
        $this->Image('logo.jpg', 10, 8, 25);
        $this->SetFont('Arial', 'B', 15);
        // Se eliminó el "Cell(80)" fijo y se usó ancho 0 para centrado automático
        $this->Cell(0, 10, 'SAP Ocosingo - Sistema de Agua Potable', 0, 0, 'C');
        $this->Ln(8);
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, utf8_decode('Ocosingo, Chiapas'), 0, 0, 'C');
        $this->Ln(20);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// Inicializar PDF en modo Horizontal ('L' de Landscape)
$pdf = new PDF('L', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(36, 75, 107);
$pdf->Cell(0, 10, utf8_decode('PLANTILLA DE PERSONAL ACTIVO'), 0, 1, 'C');
$pdf->Ln(5);

// ==========================================
// CÁLCULO PARA CENTRAR LA TABLA EN LA HOJA
// ==========================================
// Al pasar a horizontal, tenemos más espacio. Se ajustaron los anchos para aprovechar la hoja.
// Suma de los nuevos anchos: 15 + 60 + 80 + 35 + 30 + 40 = 260
$ancho_tabla = 260; 
$margen_izquierdo = ($pdf->GetPageWidth() - $ancho_tabla) / 2;

// Aplicar margen izquierdo dinámico
$pdf->SetLeftMargin($margen_izquierdo);
$pdf->SetX($margen_izquierdo); 

$pdf->SetFillColor(36, 75, 107);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 10);

// ENCABEZADOS REDIMENSIONADOS
$pdf->Cell(15, 10, 'Id', 1, 0, 'C', true);
$pdf->Cell(60, 10, 'Nombre', 1, 0, 'C', true);
$pdf->Cell(80, 10, utf8_decode('Dirección'), 1, 0, 'C', true);
$pdf->Cell(35, 10, utf8_decode('Teléfono'), 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Salario', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Puesto', 1, 1, 'C', true); 

$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);

$objEmpleado = new empleados();
$datos = $objEmpleado->listar();

while($row = mysqli_fetch_assoc($datos)){
    $pdf->Cell(15, 10, $row['id_emp'], 1, 0, 'C');
    
    // Se aumentó el límite de substr para aprovechar el nuevo ancho de las celdas
    $pdf->Cell(60, 10, utf8_decode(substr($row['nom_emp'], 0, 35)), 1, 0, 'L');
    $pdf->Cell(80, 10, utf8_decode(substr($row['dir_emp'], 0, 45)), 1, 0, 'L');
    $pdf->Cell(35, 10, $row['tel_emp'], 1, 0, 'C');
    $pdf->Cell(30, 10, '$' . number_format($row['salario'], 2), 1, 0, 'C');
    $pdf->Cell(40, 10, utf8_decode(substr($row['puesto'], 0, 25)), 1, 1, 'C');
}

// ==========================================
// DISEÑO DEL PIE DE DOCUMENTO (FECHA Y FIRMA)
// ==========================================
$pdf->Ln(20); 

$y_actual = $pdf->GetY();

// 1. Fecha y hora de emisión (Alineado a la izquierda)
$pdf->SetXY($margen_izquierdo, $y_actual);
$pdf->SetFont('Arial', 'I', 10);
$fecha_hora = date('d/m/Y \a \l\a\s h:i:s A'); 
$pdf->Cell(100, 10, utf8_decode('Fecha y hora de emisión: ' . $fecha_hora), 0, 0, 'L');

// 2. Línea y Firma de Administrador (Alineado a la derecha)
$ancho_linea_firma = 70;
$x_firma = ($margen_izquierdo + $ancho_tabla) - $ancho_linea_firma; 

$pdf->Line($x_firma, $y_actual + 10, $x_firma + $ancho_linea_firma, $y_actual + 10);

$pdf->SetXY($x_firma, $y_actual + 10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell($ancho_linea_firma, 10, 'Administrador', 0, 0, 'C');

// GENERAR PDF
$pdf->Output();
?>