<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: reportes/reporte_reporte.php
   PARA QUÉ SIRVE: Genera el PDF de reportes.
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
require_once('../clases/reportes.php');

class PDF extends FPDF {
    function Header() {
        $this->Image('logo.jpg', 10, 8, 25);
        $this->SetFont('Arial', 'B', 15);
        // Al usar 0 como ancho, FPDF centra el texto en toda la hoja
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
$pdf->SetTextColor(36, 75, 107); // Color azul del diseño
$pdf->Cell(0, 10, utf8_decode('HISTORIAL DE REPORTES CIUDADANOS'), 0, 1, 'C');
$pdf->Ln(5);

// ==========================================
// CÁLCULO PARA CENTRAR LA TABLA EN LA HOJA
// ==========================================
// Suma real de las columnas: 20 + 40 + 30 + 80 + 25 + 25 = 220
$ancho_tabla = 220; 
$margen_izquierdo = ($pdf->GetPageWidth() - $ancho_tabla) / 2;

// Aplicar el margen izquierdo para centrar la tabla
$pdf->SetLeftMargin($margen_izquierdo);
$pdf->SetX($margen_izquierdo); 

$pdf->SetFillColor(36, 75, 107);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 9);

// Cabeceras
$pdf->Cell(20, 10, 'Folio', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Cliente', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Falla', 1, 0, 'C', true);
$pdf->Cell(80, 10, utf8_decode('Dirección / referencia'), 1, 0, 'C', true);
$pdf->Cell(25, 10, 'Fecha', 1, 0, 'C', true);
$pdf->Cell(25, 10, 'Estatus', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(0, 0, 0);

$objReporte = new reportes();
$datos = $objReporte->listar();

while($row = mysqli_fetch_assoc($datos)){
    $pdf->Cell(20, 10, 'REP-00' . $row['id_rep'], 1, 0, 'C');
    $pdf->Cell(40, 10, utf8_decode(substr($row['nom_cli'], 0, 25)), 1, 0, 'L'); 
    $pdf->Cell(30, 10, utf8_decode(substr($row['tipo_rep'], 0, 15)), 1, 0, 'C');
    $ubicacionTexto = $row['dom_rep_1'];
    if (!empty($row['dom_rep_2'])) { $ubicacionTexto .= ' / Ref: ' . $row['dom_rep_2']; }
    $pdf->Cell(80, 10, utf8_decode(substr($ubicacionTexto, 0, 50)), 1, 0, 'L');
    $pdf->Cell(25, 10, $row['fecha_rep'], 1, 0, 'C'); 
    $pdf->Cell(25, 10, utf8_decode($row['estado']), 1, 1, 'C');
}

// ==========================================
// DISEÑO DEL PIE DE DOCUMENTO (COMO EN CLIENTES)
// ==========================================
$pdf->Ln(20); // Damos un respiro después de la tabla

// Guardamos la posición Y actual para alinear ambos elementos en la misma línea
$y_actual = $pdf->GetY();

// 1. Fecha y hora de emisión (Alineado a la izquierda con el borde de la tabla)
$pdf->SetXY($margen_izquierdo, $y_actual);
$pdf->SetFont('Arial', 'I', 10);
$fecha_hora = date('d/m/Y \a \l\a\s h:i:s A'); // Formato: 14/08/2026 a las 01:54:57 AM
$pdf->Cell(100, 10, utf8_decode('Fecha y hora de emisión: ' . $fecha_hora), 0, 0, 'L');

// 2. Línea y Firma de Administrador (Alineado a la derecha con el borde de la tabla)
$ancho_linea_firma = 70;
$x_firma = ($margen_izquierdo + $ancho_tabla) - $ancho_linea_firma; // Calcula la posición exacta derecha

// Dibujar la línea superior
$pdf->Line($x_firma, $y_actual + 10, $x_firma + $ancho_linea_firma, $y_actual + 10);

// Texto centrado debajo de la línea
$pdf->SetXY($x_firma, $y_actual + 10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell($ancho_linea_firma, 10, 'Administrador', 0, 0, 'C');

$pdf->Output();
?>