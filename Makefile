setup:
	composer install
	bin/console doctrine:database:create --if-not-exists
	bin/console doctrine:migrations:migrate -n
test:
	bin/phpunit
fixtures:
	bin/console doctrine:fixtures:load -n
