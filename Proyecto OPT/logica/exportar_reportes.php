<?php
// Excel usa un archivo XLSX real. PDF usa la biblioteca FPDF incluida, como el CAPTCHA usa su biblioteca.
if (!defined("ACCESO_APLICACION")) exit;
require_once dirname(__DIR__) . "/vendor/fpdf/fpdf.php";

function textoXmlReporte($texto)
{
    return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u','',(string)$texto),ENT_XML1|ENT_QUOTES,"UTF-8");
}

function letraColumnaReporte($numero)
{
    $letra="";
    do {$letra=chr(65+$numero%26).$letra;$numero=(int)floor($numero/26)-1;} while ($numero>=0);
    return $letra;
}

function escribirExcelReporte($ruta,$titulo,$periodo,$cabeceras,$filas,$moneda=[],$totales=[])
{
    $ultima=letraColumnaReporte(count($cabeceras)-1);$ultimaFila=4+count($filas);$filaTotal=$ultimaFila+2;
    $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="A1:'.$ultima.$filaTotal.'"/><sheetViews><sheetView workbookViewId="0" showGridLines="0" zoomScale="85"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
    // Anchos acotados: los importes se leen completos sin extender el reporte de más.
    $anchos=count($cabeceras)===9 ? [10,14,15,28,17,16,16,16,15] : [20,36,20,20,20];
    foreach ($cabeceras as $i=>$texto) $xml.='<col min="'.($i+1).'" max="'.($i+1).'" width="'.($anchos[$i] ?? 20).'" customWidth="1"/>';
    $xml.='<col min="'.(count($cabeceras)+1).'" max="16384" hidden="1"/>';
    $xml.='</cols><sheetData><row r="1" ht="28" customHeight="1"><c r="A1" t="inlineStr" s="3"><is><t>'.textoXmlReporte($titulo).'</t></is></c></row><row r="2"><c r="A2" t="inlineStr"><is><t>'.textoXmlReporte($periodo).'</t></is></c></row><row r="4" ht="24" customHeight="1">';
    foreach ($cabeceras as $i=>$texto) $xml.='<c r="'.letraColumnaReporte($i).'4" t="inlineStr" s="1"><is><t>'.textoXmlReporte($texto).'</t></is></c>';
    $xml.='</row>';
    foreach ($filas as $indice=>$fila) {
        // El alto acompaña al texto largo, sin ensanchar indefinidamente las columnas.
        $altoFila=32;
        foreach ($fila as $i=>$valor) if (is_string($valor)) $altoFila=max($altoFila,16*(int)ceil(mb_strlen($valor)/max(1,($anchos[$i] ?? 20)-5))+6);
        $numero=$indice+5;$xml.='<row r="'.$numero.'" ht="'.$altoFila.'" customHeight="1">';
        foreach ($fila as $i=>$valor) {
            $celda=letraColumnaReporte($i).$numero;
            // El texto se escribe como texto aunque empiece por =, +, - o @.
            if (is_int($valor) || is_float($valor)) $xml.='<c r="'.$celda.'" s="'.(in_array($i,$moneda,true)?2:5).'"><v>'.(is_finite((float)$valor)?$valor:0).'</v></c>';
            else $xml.='<c r="'.$celda.'" t="inlineStr" s="'.(in_array($i,[0,1,2,4,8],true)?5:0).'"><is><t xml:space="preserve">'.textoXmlReporte($valor).'</t></is></c>';
        }
        $xml.='</row>';
    }
    $numero=$ultimaFila+2;$etiquetaFinal=$totales ? "Totales" : "Registros: ".count($filas);
    $xml.='<row r="'.$numero.'" ht="26" customHeight="1"><c r="A'.$numero.'" t="inlineStr" s="3"><is><t>'.textoXmlReporte($etiquetaFinal).'</t></is></c>';
    foreach ($totales as $columna=>$total) {
        $letra=letraColumnaReporte($columna);$formula=count($filas) ? 'SUM('.$letra.'5:'.$letra.$ultimaFila.')' : '0';
        $xml.='<c r="'.$letra.$numero.'" s="4"><f>'.$formula.'</f><v>'.$total.'</v></c>';
    }
    $xml.='</row></sheetData><autoFilter ref="A4:'.$ultima.max(4,$ultimaFila).'"/><mergeCells count="2"><mergeCell ref="A1:'.$ultima.'1"/><mergeCell ref="A2:'.$ultima.'2"/></mergeCells><printOptions horizontalCentered="1"/><pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    $zip=new ZipArchive();if ($zip->open($ruta,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true) throw new RuntimeException("No se pudo crear el archivo Excel.");
    $zip->addFromString('[Content_Types].xml','<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $zip->addFromString('_rels/.rels','<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml','<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Area" localSheetId="0">Reporte!$A$1:$'.$ultima.'$'.$filaTotal.'</definedName><definedName name="_xlnm.Print_Titles" localSheetId="0">Reporte!$1:$4</definedName></definedNames><calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels','<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString('xl/styles.xml','<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEAE5EF"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0"><alignment wrapText="1" vertical="center" horizontal="center"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="center"/></xf><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf><xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="center"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
    $zip->addFromString('xl/worksheets/sheet1.xml',$xml);
    if (!$zip->close()) throw new RuntimeException("No se pudo guardar el archivo Excel.");
}

function textoPdfReporte($texto)
{
    return mb_convert_encoding((string)$texto,"Windows-1252","UTF-8");
}

function escribirPdfReporte($ruta,$titulo,$periodo,$cabeceras,$filas,$moneda=[],$totales=[])
{
    $pdf=new FPDF("L","mm","A4");$pdf->SetMargins(10,10,10);$pdf->SetAutoPageBreak(false);
    $pdf->SetTitle($titulo,true);$anchos=array_fill(0,count($cabeceras),277/count($cabeceras));
    if (count($cabeceras)===9) $anchos=[15,24,25,52,32,31,31,33,34];
    if (count($cabeceras)===5) $anchos=[40,100,45,45,47];
    $encabezado=function() use ($pdf,$titulo,$periodo,$cabeceras,$anchos) {
        $pdf->AddPage();$pdf->SetTextColor(0);$pdf->SetFont("Arial","B",15);$pdf->Cell(0,9,textoPdfReporte($titulo),0,1);
        $pdf->SetFont("Arial","",10);$pdf->Cell(0,7,textoPdfReporte($periodo),0,1);$pdf->Ln(3);
        $pdf->SetFillColor(234,229,239);$pdf->SetFont("Arial","B",9);
        foreach ($cabeceras as $i=>$cabecera) $pdf->Cell($anchos[$i],9,textoPdfReporte($cabecera),1,0,"L",true);
        $pdf->Ln();$pdf->SetFont("Arial","",9);
    };
    $encabezado();
    foreach ($filas as $fila) {
        // Calcular el alto con el ancho real de la fuente evita recortar nombres o importes.
        $lineas=1;
        foreach ($fila as $i=>$valor) {
            $texto=in_array($i,$moneda,true)?number_format((float)$valor,2,',','.'):(string)$valor;
            $lineas=max($lineas,(int)ceil($pdf->GetStringWidth(textoPdfReporte($texto))/max(1,$anchos[$i]-4)));
        }
        $alto=max(8,$lineas*5+2);
        if ($pdf->GetY()+$alto>188) {$pdf->SetY(194);$pdf->Cell(0,5,"Pagina ".$pdf->PageNo(),0,0,"R");$encabezado();}
        $x=$pdf->GetX();$y=$pdf->GetY();
        foreach ($fila as $i=>$valor) {
            $texto=in_array($i,$moneda,true)?number_format((float)$valor,2,',','.'):(string)$valor;
            $pdf->Rect($x,$y,$anchos[$i],$alto);$pdf->SetXY($x+1,$y+1);$pdf->MultiCell($anchos[$i]-2,5,textoPdfReporte($texto),0,in_array($i,$moneda,true)?"R":"L");$x+=$anchos[$i];
        }
        $pdf->SetXY(10,$y+$alto);
    }
    if ($pdf->GetY()+13+count($totales)*6>188) {
        $pdf->SetY(194);$pdf->Cell(0,5,"Pagina ".$pdf->PageNo(),0,0,"R");$encabezado();
    }
    $pdf->Ln(3);$pdf->SetFont("Arial","B",10);$pdf->Cell(0,7,textoPdfReporte("Registros: ".count($filas)),0,1);
    foreach ($totales as $i=>$total) $pdf->Cell(0,6,textoPdfReporte($cabeceras[$i].": ".number_format((float)$total,2,',','.')),0,1);
    $pdf->SetY(194);$pdf->SetFont("Arial","",9);$pdf->Cell(0,5,"Pagina ".$pdf->PageNo(),0,0,"R");$pdf->Output("F",$ruta);
}
