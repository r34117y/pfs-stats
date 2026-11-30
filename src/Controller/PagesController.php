<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PagesController extends AbstractController
{
    #[Route('/', name: 'app_ranking_page')]
    #[Route('/rank', name: 'app_current_ranking_page')]
    public function rank(): Response
    {
        return $this->render('static/rank.html.twig');
    }

    #[Route('/old-rank', name: 'app_old_ranking_page')]
    public function oldRank(): Response
    {
        return $this->render('static/old_rank.html.twig');
    }

    #[Route('/players', name: 'app_players_page')]
    public function players(): Response
    {
        return $this->render('static/players.html.twig');
    }

    #[Route('/players/{playerSlug}', name: 'app_player_profile_page', methods: ['GET'])]
    public function playerProfile(string $playerSlug): Response
    {
        return $this->render('static/player_profile.html.twig', [
            'playerSlug' => $playerSlug,
        ]);
    }

    #[Route('/players/{playerSlug}/tournaments', name: 'app_player_tournaments_page', methods: ['GET'])]
    public function playerTournaments(string $playerSlug): Response
    {
        return $this->render('static/player_tournaments.html.twig', [
            'playerSlug' => $playerSlug,
        ]);
    }

    #[Route('/players/{playerSlug}/rank-history', name: 'app_player_rank_history_page', methods: ['GET'])]
    public function playerRankHistory(string $playerSlug): Response
    {
        return $this->render('static/player_rank_history.html.twig', [
            'playerSlug' => $playerSlug,
        ]);
    }

    #[Route('/players/{playerSlug}/records', name: 'app_player_records_page', methods: ['GET'])]
    public function playerRecords(string $playerSlug): Response
    {
        return $this->render('static/player_records.html.twig', [
            'playerSlug' => $playerSlug,
        ]);
    }

    #[Route('/players/{playerSlug}/game-balance', name: 'app_player_game_balance_page', methods: ['GET'])]
    public function playerGameBalance(string $playerSlug): Response
    {
        return $this->render('static/player_game_balance.html.twig', [
            'playerSlug' => $playerSlug,
        ]);
    }

    #[Route('/clubs/{organizationId}/kmp/{qualificationId}', name: 'app_club_kmp_page', methods: ['GET'])]
    public function clubKmp(int $organizationId, int $qualificationId): Response
    {
        return $this->render('static/club_kmp.html.twig', ['organizationId'=>$organizationId, 'qualificationId'=>$qualificationId]);
    }

    #[Route('/clubs/{organizationId}/gp', name: 'app_club_gp_page', methods: ['GET'])]
    public function clubGp(int $organizationId): Response
    {
        return $this->render('static/club_gp.html.twig', ['organizationId' => $organizationId]);
    }

    #[Route('/clubs', name: 'app_clubs_page')]
    public function clubs(): Response
    {
        return $this->render('static/clubs.html.twig');
    }

    #[Route('/stats', name: 'app_stats_page')]
    public function stats(): Response
    {
        return $this->render('static/stats.html.twig');
    }

    #[Route('/stats/all-times-results', name: 'app_stats_all_times_results_page', methods: ['GET'])]
    public function statsAllTimesResults(): Response
    {
        return $this->render('static/stats_all_times_results.html.twig');
    }

    #[Route('/stats/all-time-summary', name: 'app_stats_all_time_summary_page', methods: ['GET'])]
    public function statsAllTimeSummary(): Response
    {
        return $this->render('static/stats_all_time_summary.html.twig');
    }

    #[Route('/stats/games', name: 'app_stats_games_page', methods: ['GET'])]
    public function statsGames(): Response
    {
        return $this->render('static/stats_games.html.twig');
    }

    #[Route('/stats/games-won', name: 'app_stats_games_won_page', methods: ['GET'])]
    public function statsGamesWon(): Response
    {
        return $this->render('static/stats_games_won.html.twig');
    }

    #[Route('/stats/tournaments', name: 'app_stats_tournaments_page', methods: ['GET'])]
    public function statsTournaments(): Response
    {
        return $this->render('static/stats_tournaments.html.twig');
    }

    #[Route('/stats/avg-points-per-game', name: 'app_stats_avg_points_per_game_page', methods: ['GET'])]
    public function statsAvgPointsPerGame(): Response
    {
        return $this->render('static/stats_avg_points_per_game.html.twig');
    }

    #[Route('/stats/avg-opponents-points', name: 'app_stats_avg_opponents_points_page', methods: ['GET'])]
    public function statsAvgOpponentsPoints(): Response
    {
        return $this->render('static/stats_avg_opponents_points.html.twig');
    }

    #[Route('/stats/avg-points-sum', name: 'app_stats_avg_points_sum_page', methods: ['GET'])]
    public function statsAvgPointsSum(): Response
    {
        return $this->render('static/stats_avg_points_sum.html.twig');
    }

    #[Route('/stats/avg-points-difference', name: 'app_stats_avg_points_difference_page', methods: ['GET'])]
    public function statsAvgPointsDifference(): Response
    {
        return $this->render('static/stats_avg_points_difference.html.twig');
    }

    #[Route('/stats/games-over-400', name: 'app_stats_games_over_400_page', methods: ['GET'])]
    public function statsGamesOver400(): Response
    {
        return $this->render('static/stats_games_over_400.html.twig');
    }

    #[Route('/stats/rank-all-games', name: 'app_stats_rank_all_games_page', methods: ['GET'])]
    public function statsRankAllGames(): Response
    {
        return $this->render('static/stats_rank_all_games.html.twig');
    }

    #[Route('/stats/highest-rank', name: 'app_stats_highest_rank_page', methods: ['GET'])]
    public function statsHighestRank(): Response
    {
        return $this->render('static/stats_highest_rank.html.twig');
    }

    #[Route('/stats/highest-rank-position', name: 'app_stats_highest_rank_position_page', methods: ['GET'])]
    public function statsHighestRankPosition(): Response
    {
        return $this->render('static/stats_highest_rank_position.html.twig');
    }

    #[Route('/stats/ranking-leaders', name: 'app_stats_ranking_leaders_page', methods: ['GET'])]
    public function statsRankingLeaders(): Response
    {
        return $this->render('static/stats_ranking_leaders.html.twig');
    }

    #[Route('/stats/different-opponents', name: 'app_stats_different_opponents_page', methods: ['GET'])]
    public function statsDifferentOpponents(): Response
    {
        return $this->render('static/stats_different_opponents.html.twig');
    }

    #[Route('/stats/most-small-points', name: 'app_stats_most_small_points_page', methods: ['GET'])]
    public function statsMostSmallPoints(): Response
    {
        return $this->render('static/stats_most_small_points.html.twig');
    }

    #[Route('/stats/least-small-points', name: 'app_stats_least_small_points_page', methods: ['GET'])]
    public function statsLeastSmallPoints(): Response
    {
        return $this->render('static/stats_least_small_points.html.twig');
    }

    #[Route('/stats/highest-points-sum', name: 'app_stats_highest_points_sum_page', methods: ['GET'])]
    public function statsHighestPointsSum(): Response
    {
        return $this->render('static/stats_highest_points_sum.html.twig');
    }

    #[Route('/stats/lowest-points-sum', name: 'app_stats_lowest_points_sum_page', methods: ['GET'])]
    public function statsLowestPointsSum(): Response
    {
        return $this->render('static/stats_lowest_points_sum.html.twig');
    }

    #[Route('/stats/highest-victory', name: 'app_stats_highest_victory_page', methods: ['GET'])]
    public function statsHighestVictory(): Response
    {
        return $this->render('static/stats_highest_victory.html.twig');
    }

    #[Route('/stats/highest-draw', name: 'app_stats_highest_draw_page', methods: ['GET'])]
    public function statsHighestDraw(): Response
    {
        return $this->render('static/stats_highest_draw.html.twig');
    }

    #[Route('/stats/most-points-and-loss', name: 'app_stats_most_points_and_loss_page', methods: ['GET'])]
    public function statsMostPointsAndLoss(): Response
    {
        return $this->render('static/stats_most_points_and_loss.html.twig');
    }

    #[Route('/stats/least-points-and-win', name: 'app_stats_least_points_and_win_page', methods: ['GET'])]
    public function statsLeastPointsAndWin(): Response
    {
        return $this->render('static/stats_least_points_and_win.html.twig');
    }

    #[Route('/stats/most-opponent-points-and-win', name: 'app_stats_most_opponent_points_and_win_page', methods: ['GET'])]
    public function statsMostOpponentPointsAndWin(): Response
    {
        return $this->render('static/stats_most_opponent_points_and_win.html.twig');
    }

    #[Route('/stats/least-opponent-points-and-loss', name: 'app_stats_least_opponent_points_and_loss_page', methods: ['GET'])]
    public function statsLeastOpponentPointsAndLoss(): Response
    {
        return $this->render('static/stats_least_opponent_points_and_loss.html.twig');
    }

    #[Route('/stats/longest-win-streaks', name: 'app_stats_longest_win_streaks_page', methods: ['GET'])]
    public function statsLongestWinStreaks(): Response
    {
        return $this->render('static/stats_longest_win_streaks.html.twig');
    }

    #[Route('/stats/longest-loss-streaks', name: 'app_stats_longest_loss_streaks_page', methods: ['GET'])]
    public function statsLongestLossStreaks(): Response
    {
        return $this->render('static/stats_longest_loss_streaks.html.twig');
    }

    #[Route('/stats/longest-streak-min-350', name: 'app_stats_longest_streak_min_350_page', methods: ['GET'])]
    public function statsLongestStreakMin350(): Response
    {
        return $this->render('static/stats_longest_streak_min_350.html.twig');
    }

    #[Route('/stats/longest-streak-min-400', name: 'app_stats_longest_streak_min_400_page', methods: ['GET'])]
    public function statsLongestStreakMin400(): Response
    {
        return $this->render('static/stats_longest_streak_min_400.html.twig');
    }

    #[Route('/stats/longest-streak-sum-min-750', name: 'app_stats_longest_streak_sum_min_750_page', methods: ['GET'])]
    public function statsLongestStreakSumMin750(): Response
    {
        return $this->render('static/stats_longest_streak_sum_min_750.html.twig');
    }

    #[Route('/stats/longest-streak-sum-min-800', name: 'app_stats_longest_streak_sum_min_800_page', methods: ['GET'])]
    public function statsLongestStreakSumMin800(): Response
    {
        return $this->render('static/stats_longest_streak_sum_min_800.html.twig');
    }

    #[Route('/stats/longest-win-streak-vs-player', name: 'app_stats_longest_win_streak_vs_player_page', methods: ['GET'])]
    public function statsLongestWinStreakVsPlayer(): Response
    {
        return $this->render('static/stats_longest_win_streak_vs_player.html.twig');
    }

    #[Route('/stats/highest-tournament-rank-record', name: 'app_stats_highest_tournament_rank_record_page', methods: ['GET'])]
    public function statsHighestTournamentRankRecord(): Response
    {
        return $this->render('static/stats_highest_tournament_rank_record.html.twig');
    }

    #[Route('/stats/lowest-tournament-rank-record', name: 'app_stats_lowest_tournament_rank_record_page', methods: ['GET'])]
    public function statsLowestTournamentRankRecord(): Response
    {
        return $this->render('static/stats_lowest_tournament_rank_record.html.twig');
    }

    #[Route('/stats/highest-avg-small-points', name: 'app_stats_highest_avg_small_points_page', methods: ['GET'])]
    public function statsHighestAvgSmallPoints(): Response
    {
        return $this->render('static/stats_highest_avg_small_points.html.twig');
    }

    #[Route('/stats/lowest-avg-small-points', name: 'app_stats_lowest_avg_small_points_page', methods: ['GET'])]
    public function statsLowestAvgSmallPoints(): Response
    {
        return $this->render('static/stats_lowest_avg_small_points.html.twig');
    }

    #[Route('/stats/highest-avg-points-sum', name: 'app_stats_highest_avg_points_sum_page', methods: ['GET'])]
    public function statsHighestAvgPointsSum(): Response
    {
        return $this->render('static/stats_highest_avg_points_sum.html.twig');
    }

    #[Route('/stats/lowest-avg-points-sum', name: 'app_stats_lowest_avg_points_sum_page', methods: ['GET'])]
    public function statsLowestAvgPointsSum(): Response
    {
        return $this->render('static/stats_lowest_avg_points_sum.html.twig');
    }

    #[Route('/stats/highest-avg-points-diff', name: 'app_stats_highest_avg_points_diff_page', methods: ['GET'])]
    public function statsHighestAvgPointsDiff(): Response
    {
        return $this->render('static/stats_highest_avg_points_diff.html.twig');
    }

    #[Route('/stats/lowest-avg-points-diff', name: 'app_stats_lowest_avg_points_diff_page', methods: ['GET'])]
    public function statsLowestAvgPointsDiff(): Response
    {
        return $this->render('static/stats_lowest_avg_points_diff.html.twig');
    }

    #[Route('/stats/yearly-all-times-results', name: 'app_stats_yearly_all_times_results_page', methods: ['GET'])]
    public function statsYearlyAllTimesResults(): Response
    {
        return $this->render('static/stats_yearly_all_times_results.html.twig');
    }

    #[Route('/stats/yearly-ranking-summary', name: 'app_stats_yearly_ranking_summary_page', methods: ['GET'])]
    public function statsYearlyRankingSummary(): Response
    {
        return $this->render('static/stats_yearly_ranking_summary.html.twig');
    }

    #[Route('/tournaments', name: 'app_tournaments_page')]
    public function tournaments(): Response
    {
        return $this->render('static/tournaments.html.twig');
    }

    #[Route('/games', name: 'app_games_page', methods: ['GET'])]
    public function games(): Response
    {
        return $this->render('static/games.html.twig');
    }

    #[Route('/games/{id<\d+-\d+-\d+>}', name: 'app_game_details_page', methods: ['GET'])]
    public function gameDetails(string $id): Response
    {
        return $this->render('static/game_details.html.twig', [
            'gameId' => $id,
        ]);
    }

    #[Route('/tournaments/{tournamentId<\d+>}', name: 'app_tournament_details_page', methods: ['GET'])]
    public function tournamentDetails(int $tournamentId): Response
    {
        return $this->render('static/tournament_details.html.twig', [
            'tournamentId' => $tournamentId,
        ]);
    }

    #[Route('/tournaments/{tournamentId<\d+>}/players/{playerSlug}', name: 'app_player_tournament_summary_page', methods: ['GET'])]
    public function playerTournamentSummary(int $tournamentId, string $playerSlug): Response
    {
        return $this->render('static/player_tournament_summary.html.twig', [
            'tournamentId' => $tournamentId,
            'playerSlug' => $playerSlug,
        ]);
    }
}
