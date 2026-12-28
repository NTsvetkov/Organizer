<?php

namespace App\Command;

use App\Service\UserPasswordManager;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

/**
 * Asks for a new password twice, without showing it.
 */
final class PasswordPrompt
{
    /** Returns null when the two passwords differ. */
    public function ask(QuestionHelper $questionHelper, InputInterface $input, OutputInterface $output): ?string
    {
        $passwordQuestion = new Question('Нова парола (скрита): ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setValidator(function (mixed $password): string {
            if (!is_string($password) || mb_strlen($password) < UserPasswordManager::MINIMUM_LENGTH) {
                throw new \RuntimeException(sprintf('Паролата трябва да съдържа поне %d символа.', UserPasswordManager::MINIMUM_LENGTH));
            }

            return $password;
        });
        $passwordQuestion->setMaxAttempts(3);
        $plainPassword = $questionHelper->ask($input, $output, $passwordQuestion);

        $confirmationQuestion = new Question('Повтори новата парола (скрита): ');
        $confirmationQuestion->setHidden(true);
        $confirmation = $questionHelper->ask($input, $output, $confirmationQuestion);

        return is_string($confirmation) && hash_equals($plainPassword, $confirmation) ? $plainPassword : null;
    }
}
