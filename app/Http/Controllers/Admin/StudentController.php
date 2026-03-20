<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminFireMail;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;


class StudentController extends Controller
{
 public function index()
{
    // Students yahan nahi aayenge ab — DataTable AJAX se fetch karega
    $stats = [
        'total'  => Student::count(),
        'admins' => Student::where('role', 'admin')->count(),
        'users'  => Student::where('role', 'user')->count(),
        'active' => Student::where('status', 'active')->count(),
    ];

    return view('admin.index', compact('stats'));
}
    // ── Create form ───────────────────────────────────────
    public function create()
    {
        return view('admin.create');
    }

    // ── Store new student ─────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:students,email',
            'course'   => 'required|string|max:255',
            'password' => 'required|string|min:6|confirmed',
            'role'     => 'required|in:admin,user',
            'status'   => 'required|in:active,inactive',
            'image'    => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $imagepath = $request->hasFile('image')
            ? $request->file('image')->store('students', 'public')
            : null;

        Student::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'course'   => $request->course,
            'password' => $request->password, // auto hashed by casts
            'role'     => $request->role,
            'status'   => $request->status,
            'image'    => $imagepath,
        ]);

        return redirect()->route('admin.dashboard')
               ->with('success', 'Student created successfully!');
    }

    // ── Edit form ─────────────────────────────────────────
    public function edit(Student $student)
    {
        return view('admin.edit', compact('student'));
    }

    // ── Update student ────────────────────────────────────
    public function update(Request $request, Student $student)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:students,email,' . $student->id,
            'course'   => 'required|string|max:255',
            'password' => 'nullable|string|min:6|confirmed',
            'role'     => 'required|in:admin,user',
            'status'   => 'required|in:active,inactive',
            'image'    => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // image update
        $imagepath = $student->image;
        if($request->hasFile('image')){
            if($student->image && Storage::disk('public')->exists($student->image)){
                Storage::disk('public')->delete($student->image);
            }
            $imagepath = $request->file('image')->store('students', 'public');
        }

        // password sirf tab update karo jab diya ho
        $data = [
            'name'   => $request->name,
            'email'  => $request->email,
            'course' => $request->course,
            'role'   => $request->role,
            'status' => $request->status,
            'image'  => $imagepath,
        ];

        if($request->filled('password')){
            $data['password'] = $request->password; // auto hashed by casts
        }

        $student->update($data);

        return redirect()->route('admin.dashboard')
               ->with('success', 'Student updated successfully!');
    }

    // ── Delete student ────────────────────────────────────
    public function destroy(Student $student)
    {
        // apna account delete nahi kar sakte
        if($student->id === auth()->id()){
            return back()->with('error', 'Aap apna account delete nahi kar sakte!');
        }

        if($student->image && Storage::disk('public')->exists($student->image)){
            Storage::disk('public')->delete($student->image);
        }

        $student->delete();
       // ->update(['deleted_at' =>now()]); safely method for custom date timestamp 

        return redirect()->route('admin.dashboard')
               ->with('success', 'Student deleted successfully!');
    }


    

public function uploadFile(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:pdf,txt,doc,docx|max:10240',
    ]);

    $file     = $request->file('file');
    $fileType = strtolower($file->getClientOriginalExtension());
    $title    = '';
    $content  = '';

    if ($fileType === 'txt') {

        $raw     = file_get_contents($file->getRealPath());
        $lines   = explode("\n", $raw);
        $title   = trim($lines[0]);
        $content = trim(implode("\n", array_slice($lines, 1)));

    } elseif ($fileType === 'pdf') {

        $raw     = $this->extractPdfText($file->getRealPath());
        $lines   = explode("\n", $raw);
        $title   = trim($lines[0]);
        $content = trim(implode("\n", array_slice($lines, 1)));

    } elseif (in_array($fileType, ['doc', 'docx'])) {

        $result  = $this->extractDocxText($file->getRealPath());
        $title   = $result['title'];
        $content = $result['content'];
        $segments = $result['segments'];
    }

    // Fallback — agar title empty ho
    if (empty($title)) {
        $title = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
    }

   session([
    'file_title'   => $title,
    'file_content' => preg_replace('/^\s+/u', '', trim($content)), // ← yeh change karo
    'file_type'    => $fileType,
    'file_name'    => $file->getClientOriginalName(),
     'file_segments' => $segments ?? [], // ← add karo
    // 'file_images'   => [], 
]);
    return redirect()->back();
}

private function extractPdfText(string $path): string
{
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf    = $parser->parseFile($path);
        return $pdf->getText();
    } catch (\Throwable $e) {
        return 'PDF content extract nahi ho saka: ' . $e->getMessage();
    }
}

  private function extractDocxText(string $path): array
{
    try {
        $phpWord = \PhpOffice\PhpWord\IOFactory::load($path);

        // ── Priority 1: Document properties title ────
        $docInfo = $phpWord->getDocInfo();
        if ($docInfo && !empty(trim($docInfo->getTitle()))) {
            $docTitle = trim($docInfo->getTitle());
            if (!in_array(strtolower($docTitle), [
                'untitled', 'document', 'microsoft word', 'word document', ''
            ])) {
                $result = $this->extractContentWithImages($path);
                return [
                    'title'    => $docTitle,
                    'content'  => $result['content'],
                    'segments' => $result['segments'], // ← mixed content
                ];
            }
        }

        $result = $this->extractContentWithImages($path);

        return [
            'title'    => $result['title']
                          ?: pathinfo(basename($path), PATHINFO_FILENAME),
            'content'  => $result['content'],
            'segments' => $result['segments'],
        ];

    } catch (\Throwable $e) {
        return [
            'title'    => pathinfo(basename($path), PATHINFO_FILENAME),
            'content'  => 'DOCX extract error: ' . $e->getMessage(),
            'segments' => [],
        ];
    }
}
private function extractContentWithImages(string $path): array
{
    $segments = [];
    $title    = '';
    $content  = '';
    $imageMap = [];
    $linkMap  = [];

    try {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \Exception('Cannot open DOCX file');
        }

        // ── Step 1: Relationships ─────────────────────
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
        if ($relsXml) {
            $domRels = new \DOMDocument();
            $domRels->loadXML($relsXml);
            foreach ($domRels->getElementsByTagName('Relationship') as $rel) {
                $type   = $rel->getAttribute('Type');
                $rId    = $rel->getAttribute('Id');
                $target = $rel->getAttribute('Target');
                if (str_contains($type, '/image')) {
                    $imageMap[$rId] = ['file' => 'word/' . ltrim($target, '/')];
                }
                if (str_contains($type, '/hyperlink')) {
                    $linkMap[$rId] = $target;
                }
            }
        }

        // ── Step 2: Images save karo ──────────────────
        foreach ($imageMap as $rId => $data) {
            $filePath  = $data['file'];
            $imageData = $zip->getFromName($filePath);
            if ($imageData === false) continue;
            if (strlen($imageData) > 5 * 1024 * 1024) continue;

            $ext   = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $isWmf = in_array($ext, ['wmf', 'emf']);

            $mime = match($ext) {
                'png'        => 'image/png',
                'jpg','jpeg' => 'image/jpeg',
                'gif'        => 'image/gif',
                'webp'       => 'image/webp',
                'wmf','emf'  => 'wmf',
                default      => null,
            };
            if (!$mime) continue;

            if ($isWmf) {
                $converted = $this->convertWmfToPng($imageData, $ext);
                if ($converted) {
                    $imageName  = uniqid() . '.png';
                    $publicPath = 'temp_images/' . $imageName;
                    $mime       = 'image/png';
                    $imageData  = $converted;
                    $isWmf      = false;
                } else {
                    $imageName  = uniqid() . '.' . $ext;
                    $publicPath = 'temp_images/' . $imageName;
                }
            } else {
                $imageName  = uniqid() . '.' . $ext;
                $publicPath = 'temp_images/' . $imageName;
            }

            \Illuminate\Support\Facades\Storage::disk('public')
                ->put($publicPath, $imageData);

            $imageMap[$rId] = [
                'url'    => asset('storage/' . $publicPath),
                'mime'   => $mime,
                'name'   => basename($filePath),
                'path'   => $publicPath,
                'is_wmf' => $isWmf ?? false,
            ];
        }

        // ── Step 3: document.xml parse ────────────────
        $documentXml  = $zip->getFromName('word/document.xml');
        $numberingXml = $zip->getFromName('word/numbering.xml');
        $zip->close();

        if (!$documentXml) throw new \Exception('document.xml not found');

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadXML($documentXml);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w',  'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('r',  'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
        $xpath->registerNamespace('v',  'urn:schemas-microsoft-com:vml');
        $xpath->registerNamespace('o',  'urn:schemas-microsoft-com:office:office');

        // ── Helper: Run styling ───────────────────────
        $getRunStyle = function (\DOMNode $run) use ($xpath): array {
            $color = null;
            $c = $xpath->query('.//w:color', $run);
            if ($c->length > 0) {
                $val = $c->item(0)->getAttribute('w:val');
                if ($val && $val !== 'auto') $color = '#' . $val;
            }

            $highlight = null;
            $h = $xpath->query('.//w:highlight', $run);
            if ($h->length > 0) $highlight = $h->item(0)->getAttribute('w:val');

            $fontSize = null;
            $s = $xpath->query('.//w:sz', $run);
            if ($s->length > 0) {
                $val = (int) $s->item(0)->getAttribute('w:val');
                if ($val > 0) $fontSize = round($val / 2);
            }

            return [
                'bold'        => $xpath->query('.//w:b', $run)->length > 0,
                'italic'      => $xpath->query('.//w:i', $run)->length > 0,
                'underline'   => $xpath->query('.//w:u', $run)->length > 0,
                'strike'      => $xpath->query('.//w:strike', $run)->length > 0,
                'superscript' => $xpath->query('.//w:vertAlign[@w:val="superscript"]', $run)->length > 0,
                'subscript'   => $xpath->query('.//w:vertAlign[@w:val="subscript"]', $run)->length > 0,
                'color'       => $color,
                'highlight'   => $highlight,
                'fontSize'    => $fontSize,
            ];
        };

        // ── Helper: Paragraph styling ─────────────────
        $getParaStyle = function (\DOMNode $para) use ($xpath): array {
            $style = [
                'heading' => null, 'align'   => 'left',
                'indent'  => 0,    'isCode'  => false,
                'isQuote' => false,'numId'   => null,
                'ilvl'    => 0,    'isHr'    => false,
            ];

            $pStyle = $xpath->query('.//w:pStyle', $para);
            if ($pStyle->length > 0) {
                $val = strtolower(str_replace(' ', '', $pStyle->item(0)->getAttribute('w:val')));
                $style['heading'] = match(true) {
                    in_array($val, ['heading1','h1','title'])            => 'h1',
                    in_array($val, ['heading2','h2'])                    => 'h2',
                    in_array($val, ['heading3','h3'])                    => 'h3',
                    in_array($val, ['heading4','h4'])                    => 'h4',
                    in_array($val, ['heading5','h5'])                    => 'h5',
                    in_array($val, ['heading6','h6'])                    => 'h6',
                    in_array($val, ['quote','blockquote','intenseQuote'])=> 'quote',
                    str_contains($val, 'code')                           => 'code',
                    default                                              => null,
                };
                if ($style['heading'] === 'quote') $style['isQuote'] = true;
                if ($style['heading'] === 'code')  $style['isCode']  = true;
            }

            $jc = $xpath->query('.//w:jc', $para);
            if ($jc->length > 0) {
                $style['align'] = match($jc->item(0)->getAttribute('w:val')) {
                    'center' => 'center',
                    'right'  => 'right',
                    'both'   => 'justify',
                    default  => 'left',
                };
            }

            $ind = $xpath->query('.//w:ind', $para);
            if ($ind->length > 0) {
                $left = (int) $ind->item(0)->getAttribute('w:left');
                $style['indent'] = (int) round($left / 720);
            }

            $numId = $xpath->query('.//w:numId', $para);
            $ilvl  = $xpath->query('.//w:ilvl', $para);
            if ($numId->length > 0) {
                $style['numId'] = $numId->item(0)->getAttribute('w:val');
                $style['ilvl']  = $ilvl->length > 0
                    ? (int) $ilvl->item(0)->getAttribute('w:val') : 0;
            }

            $pBdr = $xpath->query('.//w:pBdr', $para);
            if ($pBdr->length > 0) {
                $bottom = $xpath->query('.//w:bottom', $pBdr->item(0));
                if ($bottom->length > 0) $style['isHr'] = true;
            }

            return $style;
        };

        // ── Helper: Runs to HTML ──────────────────────
        $runsToHtml = function (\DOMNode $para) use ($xpath, $getRunStyle): string {
            $html  = '';
            $nodes = $para->childNodes;

            foreach ($nodes as $node) {
                if ($node->localName !== 'r') continue;
                $textNodes = $xpath->query('.//w:t', $node);
                $text = '';
                foreach ($textNodes as $t) $text .= $t->nodeValue;
                if (empty($text)) continue;

                $s    = $getRunStyle($node);
                $html .= $this->applyRunStyle($text, $s);
            }
            return $html;
        };

        $skipPrefixes = [
            '/^meta\s*title\s*[:\-]/i',
            '/^meta\s*description\s*[:\-]/i',
            '/^tl\s*[;:]\s*dr/i',
            '/^keywords\s*[:\-]/i',
        ];

        $isSkippable = function (string $text) use ($skipPrefixes): bool {
            foreach ($skipPrefixes as $pattern) {
                if (preg_match($pattern, trim($text))) return true;
            }
            return false;
        };

        $bodyChildren = $xpath->query('//w:body/w:p | //w:body/w:tbl');

        foreach ($bodyChildren as $node) {
            $nodeName = $node->localName;

            // ── TABLE ─────────────────────────────────
            if ($nodeName === 'tbl') {
                $rows      = $xpath->query('.//w:tr', $node);
                $tableData = [];
                $isFirst   = true;

                foreach ($rows as $row) {
                    $cells   = $xpath->query('.//w:tc', $row);
                    $rowData = [];
                    foreach ($cells as $cell) {
                        $textNodes = $xpath->query('.//w:t', $cell);
                        $cellText  = '';
                        foreach ($textNodes as $t) $cellText .= $t->nodeValue;
                        $rowData[] = trim($cellText);
                    }
                    $tableData[] = ['cells' => $rowData, 'isHeader' => $isFirst];
                    $isFirst = false;
                }

                if (!empty($tableData)) {
                    $segments[] = ['type' => 'table', 'data' => $tableData];
                }
                continue;
            }

            // ── PARAGRAPH ─────────────────────────────
            if ($nodeName !== 'p') continue;

            $paraStyle = $getParaStyle($node);

            // Horizontal rule
            if ($paraStyle['isHr']) {
                $segments[] = ['type' => 'hr'];
                continue;
            }

            // ── Images ────────────────────────────────
            $hasImage = false;

            // w:drawing
            foreach ($xpath->query('.//w:drawing', $node) as $drawing) {
                foreach ($xpath->query('.//*[@r:embed]', $drawing) as $embed) {
                    $rId = $embed->getAttribute('r:embed');
                    if (empty($rId)) $rId = $embed->getAttribute('embed');
                    if ($rId && isset($imageMap[$rId]['url'])) {
                        $segments[] = ['type' => 'image', 'data' => $imageMap[$rId]];
                        $hasImage   = true;
                    }
                }
            }

            // w:pict
            foreach ($xpath->query('.//w:pict', $node) as $pict) {
                foreach ($xpath->query('.//v:imagedata', $pict) as $vmlImg) {
                    $rId = $vmlImg->getAttribute('r:id');
                    if (empty($rId)) $rId = $vmlImg->getAttribute('id');
                    if ($rId && isset($imageMap[$rId]['url'])) {
                        $segments[] = ['type' => 'image', 'data' => $imageMap[$rId]];
                        $hasImage   = true;
                    }
                }
            }

            // w:object OLE
            foreach ($xpath->query('.//w:object', $node) as $object) {
                foreach ($xpath->query('.//v:imagedata', $object) as $vmlImg) {
                    $rId = $vmlImg->getAttribute('r:id');
                    if (empty($rId)) $rId = $vmlImg->getAttribute('id');
                    if ($rId && isset($imageMap[$rId]['url'])) {
                        $segments[] = ['type' => 'image', 'data' => $imageMap[$rId]];
                        $hasImage   = true;
                    }
                }
            }

            if ($hasImage) continue;

            // ── Full text ─────────────────────────────
            $textNodes = $xpath->query('.//w:t', $node);
            $fullText  = '';
            foreach ($textNodes as $t) $fullText .= $t->nodeValue;
            if (empty(trim($fullText))) continue;

            // ── Title ─────────────────────────────────
            if (empty($title) && empty($paraStyle['numId']) && !$isSkippable($fullText)) {
                $title = trim($fullText);
                continue;
            }

            // ── Hyperlink paragraph ───────────────────
            $hyperlinks = $xpath->query('.//w:hyperlink', $node);
            if ($hyperlinks->length > 0) {
                $paraHtml = '';
                foreach ($node->childNodes as $child) {
                    if ($child->localName === 'r') {
                        $textNodes = $xpath->query('.//w:t', $child);
                        $t = '';
                        foreach ($textNodes as $tn) $t .= $tn->nodeValue;
                        if (!empty($t)) {
                            $paraHtml .= $this->applyRunStyle($t, $getRunStyle($child));
                        }
                    } elseif ($child->localName === 'hyperlink') {
                        $rId = $child->getAttribute('r:id');
                        if (empty($rId)) $rId = $child->getAttribute('id');
                        $url      = $linkMap[$rId] ?? '#';
                        $linkRuns = $xpath->query('.//w:r', $child);
                        $linkText = '';
                        foreach ($linkRuns as $lr) {
                            $textNodes = $xpath->query('.//w:t', $lr);
                            foreach ($textNodes as $t) $linkText .= $t->nodeValue;
                        }
                        if (!empty(trim($linkText))) {
                            $paraHtml .= '<a href="' . htmlspecialchars($url) . '"
                                target="_blank" rel="noopener noreferrer"
                                style="color:#4338CA;text-decoration:underline;">'
                                . htmlspecialchars($linkText) . '</a>';
                        }
                    }
                }
                if (!empty(trim(strip_tags($paraHtml)))) {
                    $segments[] = [
                        'type'  => 'html',
                        'data'  => $paraHtml,
                        'style' => ['align' => $paraStyle['align']],
                    ];
                    $content .= strip_tags($paraHtml) . "\n";
                }
                continue;
            }

            // ── List item ─────────────────────────────
            if (!empty($paraStyle['numId'])) {
                $html = $runsToHtml($node) ?: htmlspecialchars(trim($fullText));
                $segments[] = [
                    'type'  => 'list_item',
                    'data'  => $html,
                    'numId' => $paraStyle['numId'],
                    'ilvl'  => $paraStyle['ilvl'],
                ];
                $content .= '- ' . trim($fullText) . "\n";
                continue;
            }

            // ── Code block ────────────────────────────
            if ($paraStyle['isCode']) {
                $segments[] = ['type' => 'code', 'data' => trim($fullText)];
                $content   .= trim($fullText) . "\n";
                continue;
            }

            // ── Blockquote ────────────────────────────
            if ($paraStyle['isQuote'] || $paraStyle['indent'] >= 1) {
                $html = $runsToHtml($node) ?: htmlspecialchars(trim($fullText));
                $segments[] = [
                    'type'   => 'blockquote',
                    'data'   => $html,
                    'indent' => $paraStyle['indent'],
                ];
                $content .= trim($fullText) . "\n";
                continue;
            }

            // ── Heading ───────────────────────────────
            if ($paraStyle['heading'] && in_array($paraStyle['heading'], ['h1','h2','h3','h4','h5','h6'])) {
                $html = $runsToHtml($node) ?: htmlspecialchars(trim($fullText));
                $segments[] = [
                    'type'  => 'heading',
                    'data'  => $html,
                    'level' => $paraStyle['heading'],
                    'align' => $paraStyle['align'],
                ];
                $content .= trim($fullText) . "\n";
                continue;
            }

            // ── Normal paragraph ──────────────────────
            $html = $runsToHtml($node) ?: htmlspecialchars(trim($fullText));
            $segments[] = [
                'type'  => 'paragraph',
                'data'  => $html,
                'style' => [
                    'align'  => $paraStyle['align'],
                    'indent' => $paraStyle['indent'],
                ],
            ];
            $content .= trim($fullText) . "\n";
        }

        // ── Merge list_items into lists ───────────────
        $merged   = [];
        $i        = 0;
        $segs     = $segments;
        $segCount = count($segs);

        while ($i < $segCount) {
            if ($segs[$i]['type'] === 'list_item') {
                $items = [];
                while ($i < $segCount && $segs[$i]['type'] === 'list_item') {
                    $items[] = $segs[$i];
                    $i++;
                }
                $merged[] = ['type' => 'list', 'items' => $items];
            } else {
                $merged[] = $segs[$i];
                $i++;
            }
        }

    } catch (\Throwable $e) {
        return [
            'title'    => '',
            'content'  => 'Error: ' . $e->getMessage(),
            'segments' => [],
        ];
    }

    return [
        'title'    => $title,
        'content'  => preg_replace('/^\s+/u', '', trim($content)),
        'segments' => $merged ?? $segments,
    ];
}

// ── Helper — run style apply karo ────────────────────────
private function applyRunStyle(string $text, array $s): string
{
    $t   = htmlspecialchars($text);
    $css = '';

    if (!empty($s['color']))    $css .= 'color:' . $s['color'] . ';';
    if (!empty($s['fontSize'])) $css .= 'font-size:' . $s['fontSize'] . 'px;';
    if (!empty($s['highlight'])) {
        $hlColors = [
            'yellow'      => '#FFFF00', 'green'       => '#90EE90',
            'cyan'        => '#00FFFF', 'magenta'     => '#FF00FF',
            'blue'        => '#ADD8E6', 'red'         => '#FFB6C1',
            'darkBlue'    => '#00008B', 'darkCyan'    => '#008B8B',
            'darkGreen'   => '#006400', 'darkMagenta' => '#8B008B',
            'darkRed'     => '#8B0000', 'darkYellow'  => '#FFD700',
            'darkGray'    => '#A9A9A9', 'lightGray'   => '#D3D3D3',
        ];
        $css .= 'background-color:' . ($hlColors[$s['highlight']] ?? '#FFFF00') . ';';
    }

    if ($css) $t = '<span style="' . $css . '">' . $t . '</span>';
    if ($s['bold'])        $t = '<strong>' . $t . '</strong>';
    if ($s['italic'])      $t = '<em>' . $t . '</em>';
    if ($s['underline'])   $t = '<u>' . $t . '</u>';
    if ($s['strike'])      $t = '<s>' . $t . '</s>';
    if ($s['superscript']) $t = '<sup>' . $t . '</sup>';
    if ($s['subscript'])   $t = '<sub>' . $t . '</sub>';

    return $t;
}



// Pehle:
// phpWord se image source nikalta tha
// → path mila lekin rId se match nahi hota
// → unmatched block → end mein add hoti

// Ab:
// DOMDocument + XPath se document.xml seedha parse
// → r:embed attribute se exact rId milta hai
// → imageMap mein exactly match hota hai
// → Exact position pe add hota hai

// ── WMF to PNG converter ──────────────────────────────────
private function convertWmfToPng(string $imageData, string $ext): ?string
{
    if (extension_loaded('imagick')) {
        try {
            $imagick = new \Imagick();
            $imagick->readImageBlob($imageData);
            $imagick->setImageFormat('png');
            $imagick->resetIterator();
            $png = $imagick->getImagesBlob();
            $imagick->destroy();
            return $png;
        } catch (\Throwable $e) {
            \Log::warning('WMF to PNG convert failed: ' . $e->getMessage());
            return null;
        }
    }

    \Log::info('Imagick not available — WMF placeholder will show');
    return null;
}

//     private function extractDocxImages(string $path): array
// {
//     $images = [];
//     try {
//         $zip = new \ZipArchive();
//         if ($zip->open($path) !== true) return [];

//         // Temp folder banao
//         $tempDir = storage_path('app/temp/docx_images_' . uniqid());
//         if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);

//         for ($i = 0; $i < $zip->numFiles; $i++) {
//             $filename = $zip->getNameIndex($i);
//             if (!str_starts_with($filename, 'word/media/')) continue;

//             $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
//             $mime = match($ext) {
//                 'png'        => 'image/png',
//                 'jpg','jpeg' => 'image/jpeg',
//                 'gif'        => 'image/gif',
//                 'webp'       => 'image/webp',
//                 default      => null,
//             };

//             if (!$mime) continue;

//             // ✅ Base64 nahi — seedha file save karo
//             $imageData = $zip->getFromIndex($i);
//             if ($imageData === false) continue;

//             // File size check — 5MB se badi image skip karo
//             if (strlen($imageData) > 5 * 1024 * 1024) continue;

//             $imageName = uniqid() . '_' . basename($filename);
//             $savePath  = $tempDir . '/' . $imageName;
//             file_put_contents($savePath, $imageData);

//             // Public storage mein move karo
//             $publicPath = 'temp_images/' . $imageName;
//             \Illuminate\Support\Facades\Storage::disk('public')
//                 ->put($publicPath, $imageData);

//             $images[] = [
//                 'mime' => $mime,
//                 'url'  => asset('storage/' . $publicPath), // ← URL — base64 nahi
//                 'name' => basename($filename),
//                 'path' => $publicPath, // cleanup ke liye
//             ];

//             // Temp file delete karo
//             @unlink($savePath);

//             // Max 10 images
//             if (count($images) >= 10) break;
//         }

//         $zip->close();
//         @rmdir($tempDir);

//     } catch (\Throwable $e) {
//         return [];
//     }

//     return $images;
// }

// ── Helper — saara text nikalo (content ke liye) ──────────
private function extractAllText(\PhpOffice\PhpWord\PhpWord $phpWord, string $skipText): string
{
    $content = '';
    foreach ($phpWord->getSections() as $section) {
        foreach ($section->getElements() as $element) {
            $text = '';
            if (method_exists($element, 'getElements')) {
                foreach ($element->getElements() as $child) {
                    if (method_exists($child, 'getText')) {
                        $text .= $child->getText();
                    }
                }
            } elseif (method_exists($element, 'getText')) {
                $text = $element->getText();
            }
            if (!empty(trim($text)) && trim($text) !== $skipText) {
                $content .= trim($text) . "\n";
            }
        }
    }
    return trim($content);
}


    public function datatableData(Request $request)
{
    $query = Student::select([
        'id', 'name', 'email', 'course', 'role', 'status', 'created_at'
    ]);

    return DataTables::of($query)
        ->addColumn('role_badge', function (Student $student) {
            if ($student->isAdmin()) {
                return '<span class="badge text-white px-2 py-1 rounded-pill"
                              style="background:#7c3aed!important;font-size:11px">Admin</span>';
            }
            return '<span class="badge text-white px-2 py-1 rounded-pill"
                          style="background:#2563eb!important;font-size:11px">User</span>';
        })
        ->addColumn('status_badge', function (Student $student) {
            if ($student->status === 'active') {
                return '<span class="badge text-white px-2 py-1 rounded-pill"
                              style="background:#15803d!important;font-size:11px">Active</span>';
            }
            return '<span class="badge text-white px-2 py-1 rounded-pill"
                          style="background:#b91c1c!important;font-size:11px">Inactive</span>';
        })
        ->addColumn('actions', function (Student $student) {
            $editUrl   = route('admin.edit', $student);
            $deleteUrl = route('admin.destroy', $student);
            $authId    = auth()->id();

            $mailBtn = '<button type="button"
                onclick="openMailForOne(\'' . $student->id . '\',\'' . addslashes($student->name) . '\',\'' . $student->email . '\')"
                class="btn btn-sm btn-warning text-white" style="font-size:11px">Mail</button>';

            $editBtn = '<a href="' . $editUrl . '"
                class="btn btn-sm btn-primary" style="font-size:11px">Edit</a>';

            $deleteBtn = '';
            if ($student->id !== $authId) {
                $deleteBtn = '
                <form method="POST" action="' . $deleteUrl . '"
                      onsubmit="return confirm(\'Delete ' . addslashes($student->name) . '?\')"
                      style="display:inline">
                    <input type="hidden" name="_token" value="' . csrf_token() . '">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-sm btn-danger"
                            style="font-size:11px">Delete</button>
                </form>';
            }

            return '<div class="d-flex gap-1 justify-content-center">'
                . $mailBtn . $editBtn . $deleteBtn . '</div>';
        })
        ->addColumn('checkbox', function (Student $student) {
            return '<input type="checkbox"
                class="row-check form-check-input"
                value="' . $student->id . '"
                data-name="' . addslashes($student->name) . '"
                data-email="' . $student->email . '">';
        })
        ->filterColumn('role_badge', function ($query, $keyword) {
            $query->where('role', 'like', "%{$keyword}%");
        })
        ->filterColumn('status_badge', function ($query, $keyword) {
            $query->where('status', 'like', "%{$keyword}%");
        })
        ->orderColumn('role_badge', 'role $1')
        ->orderColumn('status_badge', 'status $1')
        ->rawColumns(['role_badge', 'status_badge', 'actions', 'checkbox'])
        ->addIndexColumn()
        ->make(true);
}

// ── Export CSV (Pusher + Queue version) ───────────────────
public function exportCsv(Request $request)
{
    $jobId = (string) \Illuminate\Support\Str::uuid();

    // Background mein job dispatch karo — returns instantly
    \App\Jobs\ExportStudentsCsvJob::dispatch(
        auth()->id(),
        $jobId
    );

    // Job ID return karo frontend ke liye
    return response()->json([
        'job_id'  => $jobId,
        'message' => 'Export started! Progress will update in real-time.',
    ]);
}

    // ── Send bulk / individual mail ───────────────────────
    public function sendMail(Request $request)
{
    $request->validate([
        'student_ids'   => 'required|array|min:1',
        'student_ids.*' => 'exists:students,id',
        'subject'       => 'required|string|max:255',
        'body'          => 'required|string',
        'schedule_type' => 'required|in:now,hours,days,custom',
        'schedule_hours'=> 'nullable|integer|min:1|max:720',
        'schedule_days' => 'nullable|integer|min:1|max:365',
        'schedule_date' => 'nullable|date|after:now',
    ]);

    $students = Student::whereIn('id', $request->student_ids)->get();

    // ── Schedule time calculate karo ──────────────────────
    $sendAt = match($request->schedule_type) {
        'now'    => now(),
        'hours'  => now()->addHours($request->schedule_hours ?? 1),
        'days'   => now()->addDays($request->schedule_days ?? 1),
        'custom' => \Carbon\Carbon::parse($request->schedule_date),
        default  => now(),
    };

    $isScheduled = $request->schedule_type !== 'now';
    $sent = 0;
    $failed = 0;

    foreach($students as $student){
        try {
            $mail = new AdminFireMail(
                $student,
                $request->subject,
                $request->body,
                auth()->user(),
            );

            if($isScheduled){
                // Queue mein daalo delay ke saath
                Mail::to($student->email)
                    ->later($sendAt, $mail);  // ⬅️ later() = schedule
            } else {
                // Abhi bhejo
                Mail::to($student->email)
                    ->send($mail);
            }

            $sent++;
        } catch(\Throwable $e){
            $failed++;
            \Log::error('Mail failed: ' . $e->getMessage());
        }
    }

    // ── Message banao ─────────────────────────────────────
    if($isScheduled){
        $message = "{$sent} student(s) mail has been Scheduled — ";
        $message .= match($request->schedule_type) {
            'hours'  => $request->schedule_hours . " hours Email will be sent",
            'days'   => $request->schedule_days . " Days Email will be sent",
            'custom' => $sendAt->format('d M Y, h:i A') . " Email will be sent on these time",
            default  => "Schedule has Done",
        };
    } else {
        $message = "Mail sent to {$sent} student(s).";
    }

    if($failed > 0){
        $message .= " {$failed} failed.";
    }

    return redirect()->route('admin.dashboard')
           ->with('success', $message);
}
}