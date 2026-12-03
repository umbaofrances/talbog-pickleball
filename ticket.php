<!-- TICKET -->
<?php $spotsLeft = $game['max_players'] - $game['player_total']; ?>

<article class="ticket">
    <p class="ticket-date">
        <?php echo $game['play_date']->format('D'); ?>
        <strong class="flip"><?php echo $game['play_date']->format('j'); ?></strong>
        <?php echo $game['play_date']->format('M'); ?>
    </p>

    <div class="ticket-main">
        <div>
            <h3><?php echo htmlspecialchars($game['session_name']); ?></h3>
            <p class="ticket-time"><?php echo $game['start_time']->format('g:i A'); ?> to <?php echo $game['end_time']->format('g:i A'); ?></p>
            <p>
                <?php echo htmlspecialchars($game['venue_name']); ?>,
                <?php echo $game['court_count']; ?> <?php if ($game['court_count'] === 1) { echo 'court'; } else { echo 'courts'; } ?>
            </p>
        </div>

        <div>
            <p class="level level-<?php echo strtolower($game['skill_level']); ?>">
                <?php if ($game['skill_level'] === 'Mixed') { echo 'Mixed levels'; } else { echo $game['skill_level']; } ?>
            </p>

            <!-- PADDLE RACK -->
            <div class="rack" aria-hidden="true">
                <?php for ($spot = 1; $spot <= $game['max_players']; $spot++) { ?>
                    <?php if ($spot <= $game['player_total']) { ?>
                        <span class="paddle paddle-taken"></span>
                    <?php } else { ?>
                        <span class="paddle"></span>
                    <?php } ?>
                <?php } ?>
            </div>

            <p class="rack-text">
                <?php echo $game['player_total']; ?> in,
                <?php if ($spotsLeft <= 0) { ?>
                    no spots left
                <?php } elseif ($spotsLeft === 1) { ?>
                    1 spot left
                <?php } else { ?>
                    <?php echo $spotsLeft; ?> spots left
                <?php } ?>
            </p>
        </div>
    </div>

    <div class="ticket-stub">
        <p class="price">₱<?php echo number_format($game['price']); ?></p>

        <?php if ($game['already_joined'] === 1) { ?>
            <p class="stamp">You're in</p>
        <?php } elseif ($spotsLeft <= 0) { ?>
            <p class="stamp stamp-full">Full rack</p>
        <?php } else { ?>
            <form method="post" action="join.php">
                <input type="hidden" name="session_id" value="<?php echo $game['session_id']; ?>">
                <button class="btn" type="submit">Claim a spot</button>
            </form>
        <?php } ?>
    </div>
</article>
