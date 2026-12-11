<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/certificate-render-data.php';
// Caller must authorize owner/admin and load trusted issuance record.
// TCPDF must be installed and security-reviewed separately. No public route.
function certificate_pdf_bytes($record) {
    $d=certificate_render_data($record);
    if ($d===null) return new \WP_Error('certificate_invalid','Certificate unavailable.');
    if (!class_exists('\TCPDF')) return new \WP_Error('certificate_dependency','PDF renderer unavailable.');
    try {
        $pdf=new \TCPDF('L','mm','A4',true,'UTF-8',false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(20,20,20);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->SetFillColor(17,17,17);
        $pdf->Rect(0,0,297,210,'F');
        $pdf->SetDrawColor(217,182,109);
        $pdf->SetLineWidth(0.7);
        $pdf->Rect(8,8,281,194);
        $pdf->Rect(11,11,275,188);
        $pdf->SetTextColor(217,182,109);
        $pdf->SetFont('dejavusans','B',24);
        $pdf->SetXY(20,23);
        $pdf->Cell(257,15,'TUFF BEATZ',0,1,'C');
        $pdf->SetFont('dejavusans','',12);
        $pdf->Cell(257,10,'CERTIFICATE OF COMPLETION',0,1,'C');
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('dejavusans','',14);
        $pdf->SetXY(25,54);
        $pdf->Cell(247,10,'Presented to',0,1,'C');
        $pdf->SetFont('dejavusans','B',20);
        $pdf->MultiCell(247,32,$d['student_name'],0,'C',false,1,25,65,true,0,false,true,32,'M',true);
        $pdf->SetFont('dejavusans','',15);
        $pdf->MultiCell(247,30,$d['title'],0,'C',false,1,25,100,true,0,false,true,30,'M',true);
        $pdf->SetFont('dejavusans','',11);
        $pdf->SetXY(25,138);
        $pdf->Cell(247,9,'Issued: '.$d['issued_on'],0,1,'C');
        $pdf->Cell(247,9,'Instructor: '.$d['instructor'],0,1,'C');
        $pdf->SetFont('dejavusans','',9);
        $pdf->SetXY(25,168);
        $pdf->Cell(210,8,$d['reference'],0,1,'L');
        $pdf->Cell(210,8,'Academy-issued credential',0,1,'L');
        if ($d['verification_url']!==null) {
            $pdf->write2DBarcode($d['verification_url'],'QRCODE,M',245,155,30,30,array('border'=>false,'padding'=>2,'fgcolor'=>array(0,0,0),'bgcolor'=>array(255,255,255)), 'N');
        }
        return $pdf->Output('certificate.pdf','S');
    } catch (\Throwable $e) {
        return new \WP_Error('certificate_render','Certificate rendering failed.');
    }
}
