<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CommunityReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicRelevanceQuorumTest extends TestCase
{
    use RefreshDatabase;

    private function createCitizen(string $name, string $email, string $bairro = 'Centro'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
        ]);

        $user->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Rua Principal',
            'numero' => '10',
            'bairro' => $bairro,
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        return $user;
    }

    private function createReport(User $author, string $bairro = 'Centro', string $status = 'aberto'): CommunityReport
    {
        $report = CommunityReport::create([
            'user_id' => $author->id,
            'title' => 'Buraco perigoso na via pública',
            'description' => 'Cratera aberta causando risco iminente de acidentes.',
            'category' => 'ods_09',
            'status' => $status,
        ]);

        $report->address()->create([
            'cep' => '37550000',
            'logradouro' => 'Avenida Brasil',
            'numero' => '100',
            'bairro' => $bairro,
            'cidade' => 'Pouso Alegre',
            'uf' => 'MG',
        ]);

        return $report;
    }

    public function test_quorum_percentage_is_calculated_dynamically_based_on_bairro_residents(): void
    {
        // 10 moradores no Centro (autor + 9 vizinhos)
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');
        $report = $this->createReport($author, 'Centro');

        $neighbors = [];
        for ($i = 1; $i <= 9; $i++) {
            $neighbors[] = $this->createCitizen("Vizinho {$i}", "vizinho{$i}@test.com", 'Centro');
        }

        // 3 vizinhos votam a favor -> 3 / 10 = 30.0%
        for ($i = 0; $i < 3; $i++) {
            $response = $this->actingAs($neighbors[$i])->postJson("/api/reports/{$report->id}/votes", [
                'type' => 'favorable',
            ]);
            $response->assertStatus(200);
        }

        $report->refresh();
        $this->assertEquals(3, $report->local_score);
        $this->assertEquals(30.0, $report->quorum_percentage);
        $this->assertFalse($report->is_promoted);
        $this->assertNull($report->promoted_at);
    }

    public function test_report_is_promoted_when_reaching_60_percent_quorum_with_minimum_3_votes(): void
    {
        // 5 moradores no Centro (autor + 4 vizinhos)
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');
        $report = $this->createReport($author, 'Centro');

        $neighbors = [];
        for ($i = 1; $i <= 4; $i++) {
            $neighbors[] = $this->createCitizen("Vizinho {$i}", "vizinho{$i}@test.com", 'Centro');
        }

        // 3 vizinhos votam a favor -> 3 / 5 = 60.0%
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($neighbors[$i])->postJson("/api/reports/{$report->id}/votes", [
                'type' => 'favorable',
            ]);
        }

        $report->refresh();
        $this->assertEquals(3, $report->local_upvotes_count);
        $this->assertEquals(3, $report->local_score);
        $this->assertEquals(60.0, $report->quorum_percentage);
        $this->assertTrue($report->is_promoted);
        $this->assertNotNull($report->promoted_at);
    }

    public function test_report_is_not_promoted_if_quorum_reaches_60_percent_without_minimum_3_votes_floor(): void
    {
        // Apenas 2 moradores no bairro (autor + 1 vizinho; piso de 3 votos não atingido)
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Micro Bairro');
        $report = $this->createReport($author, 'Micro Bairro');
        $neighbor1 = $this->createCitizen('Vizinho 1', 'vizinho1@test.com', 'Micro Bairro');

        // Apenas 1 vizinho pode votar (pois autor não pode votar no próprio relato) -> 1 / 2 = 50%
        // Vamos criar outro cenário: bairro com 3 moradores (autor + 2 vizinhos), ambos vizinhos votam a favor:
        // 2 / 3 = 66.7% quórum, MAS local_upvotes_count = 2 (< 3 piso mínimo)!
        $neighbor2 = $this->createCitizen('Vizinho 2', 'vizinho2@test.com', 'Micro Bairro');

        $this->actingAs($neighbor1)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);
        $this->actingAs($neighbor2)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $report->refresh();
        $this->assertEquals(2, $report->local_upvotes_count);
        $this->assertEquals(66.7, $report->quorum_percentage);
        $this->assertFalse($report->is_promoted);
        $this->assertNull($report->promoted_at);
    }

    public function test_safe_zero_quorum_when_no_residents_exist_in_neighborhood(): void
    {
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Bairro Habitado');
        // Relato em bairro sem moradores cadastrados
        $report = $this->createReport($author, 'Bairro Deserto');

        // Voto de morador de outro bairro (não local)
        $this->actingAs($author)->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $report->refresh();
        $this->assertEquals(0, $report->local_score);
        $this->assertEquals(0.0, $report->quorum_percentage);
        $this->assertFalse($report->is_promoted);
    }

    public function test_non_local_votes_do_not_count_towards_quorum(): void
    {
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');
        $report = $this->createReport($author, 'Centro');

        // 3 moradores de outro bairro votam a favor
        for ($i = 1; $i <= 3; $i++) {
            $otherCitizen = $this->createCitizen("Visitante {$i}", "visitante{$i}@test.com", 'Outro Bairro');
            $this->actingAs($otherCitizen)->postJson("/api/reports/{$report->id}/votes", [
                'type' => 'favorable',
            ]);
        }

        $report->refresh();
        $this->assertEquals(3, $report->score);
        $this->assertEquals(0, $report->local_score);
        $this->assertEquals(0.0, $report->quorum_percentage);
        $this->assertFalse($report->is_promoted);
    }

    public function test_priority_reports_endpoint_returns_promoted_reports_ordered(): void
    {
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');

        // Relato 1 com 80% quórum
        $report1 = $this->createReport($author, 'Centro');
        $report1->update([
            'is_promoted' => true,
            'promoted_at' => now()->subMinute(),
            'quorum_percentage' => 80.0,
            'local_upvotes_count' => 4,
            'local_score' => 4,
            'status' => 'aberto',
        ]);

        // Relato 2 com 60% quórum
        $report2 = $this->createReport($author, 'Centro');
        $report2->update([
            'is_promoted' => true,
            'promoted_at' => now(),
            'quorum_percentage' => 60.0,
            'local_upvotes_count' => 3,
            'local_score' => 3,
            'status' => 'aberto',
        ]);

        // Relato 3 não promovido (50%)
        $report3 = $this->createReport($author, 'Centro');
        $report3->update([
            'is_promoted' => false,
            'quorum_percentage' => 50.0,
            'status' => 'aberto',
        ]);

        $response = $this->getJson('/api/reports/priority');
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(2, $data);
        $this->assertEquals($report1->id, $data[0]['id']);
        $this->assertEquals(80.0, $data[0]['quorum_percentage']);
        $this->assertEquals($report2->id, $data[1]['id']);
        $this->assertEquals(60.0, $data[1]['quorum_percentage']);
    }

    public function test_priority_reports_endpoint_supports_status_filtering(): void
    {
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');

        $openReport = $this->createReport($author, 'Centro', 'aberto');
        $openReport->update(['is_promoted' => true, 'quorum_percentage' => 70.0, 'promoted_at' => now()]);

        $resolvedReport = $this->createReport($author, 'Centro', 'resolvido');
        $resolvedReport->update(['is_promoted' => true, 'quorum_percentage' => 90.0, 'promoted_at' => now()->subHour()]);

        // Default / status=aberto
        $responseOpen = $this->getJson('/api/reports/priority?status=aberto');
        $responseOpen->assertStatus(200);
        $dataOpen = $responseOpen->json('data');
        $this->assertCount(1, $dataOpen);
        $this->assertEquals($openReport->id, $dataOpen[0]['id']);

        // status=resolvido (Conquistas atendidas)
        $responseResolved = $this->getJson('/api/reports/priority?status=resolvido');
        $responseResolved->assertStatus(200);
        $dataResolved = $responseResolved->json('data');
        $this->assertCount(1, $dataResolved);
        $this->assertEquals($resolvedReport->id, $dataResolved[0]['id']);
    }

    public function test_report_is_automatically_demoted_when_local_downvote_drops_quorum_below_60_percent(): void
    {
        // 5 moradores no Centro (autor + 4 vizinhos)
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');
        $report = $this->createReport($author, 'Centro');

        $neighbors = [];
        for ($i = 1; $i <= 4; $i++) {
            $neighbors[] = $this->createCitizen("Vizinho {$i}", "vizinho{$i}@test.com", 'Centro');
        }

        // 3 votam a favor -> 60% -> promovido
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($neighbors[$i])->postJson("/api/reports/{$report->id}/votes", [
                'type' => 'favorable',
            ]);
        }
        $report->refresh();
        $this->assertTrue($report->is_promoted);

        // Vizinho 4 vota contra -> saldo local cai para 3 - 1 = 2 -> 2 / 5 = 40% -> despromove
        $this->actingAs($neighbors[3])->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'unfavorable',
        ]);

        $report->refresh();
        $this->assertEquals(2, $report->local_score);
        $this->assertEquals(40.0, $report->quorum_percentage);
        $this->assertFalse($report->is_promoted);
        $this->assertNull($report->promoted_at);
    }

    public function test_report_is_automatically_demoted_when_local_upvote_is_cancelled(): void
    {
        // 5 moradores no Centro (autor + 4 vizinhos)
        $author = $this->createCitizen('Autor', 'autor@test.com', 'Centro');
        $report = $this->createReport($author, 'Centro');

        $neighbors = [];
        for ($i = 1; $i <= 4; $i++) {
            $neighbors[] = $this->createCitizen("Vizinho {$i}", "vizinho{$i}@test.com", 'Centro');
        }

        // 3 votam a favor -> promovido
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($neighbors[$i])->postJson("/api/reports/{$report->id}/votes", [
                'type' => 'favorable',
            ]);
        }
        $report->refresh();
        $this->assertTrue($report->is_promoted);

        // Vizinho 2 cancela o voto (toggle favorável) -> saldo cai para 2 -> 40%
        $this->actingAs($neighbors[1])->postJson("/api/reports/{$report->id}/votes", [
            'type' => 'favorable',
        ]);

        $report->refresh();
        $this->assertEquals(2, $report->local_score);
        $this->assertEquals(40.0, $report->quorum_percentage);
        $this->assertFalse($report->is_promoted);
        $this->assertNull($report->promoted_at);
    }
}
