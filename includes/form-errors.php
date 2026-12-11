<?php 
        
        /** @var array $errors */

        if (count($errors) > 0){
        
        
        ?>

        <div class="form-message error-message">
            <ul class="error-list">
                <?php 
                    foreach($errors as $error){
                ?>

                <li class="error-list-item">
                    <?php echo $error; ?>
                </li>

                <?php


                    }
                ?>
            </ul>
        </div>

        <?php
        }
        ?>