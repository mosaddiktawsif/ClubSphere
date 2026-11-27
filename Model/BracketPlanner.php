<?php
/**
 * Pure (database-free) knockout bracket logic, so it can be unit-tested.
 */
class BracketPlanner {

    /**
     * Builds a single-elimination bracket.
     * Teams are padded to the next power of two; top seeds receive byes.
     *
     * @param int[] $teamIds in seed order (best seed first)
     * @return array list of ['round'=>int,'match'=>int,'team1'=>?int,'team2'=>?int,'bye'=>bool]
     */
    public static function plan(array $teamIds): array {
        $teamIds = array_values($teamIds);
        $n = count($teamIds);
        if ($n < 2) {
            throw new InvalidArgumentException("At least 2 teams are required to build a bracket.");
        }

        $size = 1;
        while ($size < $n) {
            $size *= 2;
        }
        $rounds = (int) log($size, 2);

        $matches = [];
        for ($i = 0; $i < $size / 2; $i++) {
            $a = $teamIds[$i] ?? null;
            $b = $teamIds[$size - 1 - $i] ?? null;
            $matches[] = [
                'round' => 1, 'match' => $i + 1,
                'team1' => $a, 'team2' => $b,
                'bye'   => ($a === null) !== ($b === null),
            ];
        }
        for ($r = 2; $r <= $rounds; $r++) {
            $count = $size / pow(2, $r);
            for ($m = 1; $m <= $count; $m++) {
                $matches[] = ['round' => $r, 'match' => $m, 'team1' => null, 'team2' => null, 'bye' => false];
            }
        }
        return $matches;
    }

    /** Where does the winner of (round, match) go? Returns [round, match, slot] or null for the final. */
    public static function nextSlot(int $round, int $match, int $totalRounds): ?array {
        if ($round >= $totalRounds) {
            return null;
        }
        return [$round + 1, (int) ceil($match / 2), ($match % 2 === 1) ? 'team1_id' : 'team2_id'];
    }

    public static function roundName(int $round, int $totalRounds): string {
        $fromEnd = $totalRounds - $round;
        if ($fromEnd === 0) return 'Final';
        if ($fromEnd === 1) return 'Semi-finals';
        if ($fromEnd === 2) return 'Quarter-finals';
        return 'Round ' . $round;
    }
}
