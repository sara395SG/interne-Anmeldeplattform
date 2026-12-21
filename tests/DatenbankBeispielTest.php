<?php


require_once __DIR__ . '/DatenbankTestCase.php';

class DatenbankBeispielTest extends DatenbankTestCase
{
  public function testEintragSchreibenUndLesen(): void
  {
    // Einen Datensatz in die Tabelle ag einfügen.
    $stmt = $this->pdo->prepare(
      'INSERT INTO ag (ag_id, name) VALUES (:ag_id, :name)'
    );

    $stmt->execute([
      'ag_id' => 999,
      'name' => 'AG Test',
    ]);

    // Den eingefügten Datensatz wieder auslesen.
    $stmt = $this->pdo->prepare(
      'SELECT name FROM ag WHERE ag_id = :ag_id'
    );

    $stmt->execute(['ag_id' => 999]);

    $name = $stmt->fetchColumn();

    // Prüfen, ob der gelesene Name dem eingefügten Namen entspricht.
    $this->assertSame('AG Test', $name);
  }

  public function testDatenbankIstZuBeginnLeer(): void
  {
    // Anzahl der Datensätze in der Tabelle ag ermitteln.
    $anzahl = $this->pdo
      ->query('SELECT COUNT(*) FROM ag')
      ->fetchColumn();

    // Prüfen, ob die Tabelle keine Datensätze enthält.
    $this->assertSame(0, (int) $anzahl);
  }
}
