<?php
//Erste beiden Zeilen immer so schreiben
use PHPUnit\Framework\TestCase;

// Um Funktionen aus unserem Code zu testen, muss hier die Datei geladen werden, in der sie stehen
// Sonst kennt der Test die Funktion nicht und bricht mit "Call to undefined function" ab
// Beispiel: require_once __DIR__ . '/../backend/functions.php';
// "__DIR__ . '/../" immer genau so lassen, nur den Pfad danach an die Datei anpassen, die getestet wird

// Dateiname und Klassenname (hier BeispielTest) müssen gleich sein und auf "Test" enden, immer extends TestCase
class BeispielTest extends TestCase
{
    // Nur die public functions, die mit "test" beginnen, werden bei pull-request und push automatisch ausgeführt
    public function testBeispiel(): void
    {
        // Mehrere asserts sind erlaubt, aber wenn einer fails werden die nächsten (in der selben Funktion) nicht durchgeführt 
        $this->assertSame(2, 1 + 1);
    }
}
