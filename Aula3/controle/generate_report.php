<?php
require_once '../db.php';
require_once 'UserActivityMonitor.php';
require('fpdf/fpdf.php');

$monitor = new UserActivityMonitor($mysqli);

class PDFReport extends FPDF {
    private $title;
    
    function __construct($title) {
        parent::__construct();
        $this->title = $title;
    }
    
    function Header() {
        $this->SetFont('Arial','B',15);
        $this->Cell(0,10,$this->title,0,1,'C');
        $this->Ln(10);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Página '.$this->PageNo(),0,0,'C');
    }
    
    function ActivityTable($header, $data) {
        $this->SetFont('Arial','B',12);
        foreach($header as $col)
            $this->Cell(40,7,$col,1);
        $this->Ln();
        
        $this->SetFont('Arial','',10);
        foreach($data as $row) {
            $this->Cell(40,6,$row['usuario'],1);
            $this->Cell(40,6,$row['total_acoes'],1);
            $this->Cell(40,6,$row['logins'],1);
            $this->Cell(40,6,$row['logouts'],1);
            $this->Cell(40,6,$row['atualizacoes'],1);
            $this->Cell(40,6,$row['exclusoes'],1);
            $this->Ln();
        }
    }
}

// Gerar relatório
$startDate = $_GET['start'] ?? date('Y-m-01');
$endDate = $_GET['end'] ?? date('Y-m-d');
$reportData = $monitor->generateActivityReport($startDate, $endDate);

$pdf = new PDFReport('Relatório de Atividades - '.date('d/m/Y'));
$pdf->AddPage();
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,"Período: $startDate até $endDate",0,1);
$pdf->Ln(5);

$header = ['Usuário', 'Total', 'Logins', 'Logouts', 'Atualizações', 'Exclusões'];
$pdf->ActivityTable($header, $reportData);

$pdf->Output('D', 'relatorio_atividades_'.date('Ymd').'.pdf');
?>