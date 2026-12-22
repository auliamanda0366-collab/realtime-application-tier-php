
<?php

class AuthController extends Controller {

    private $authService;

    public function index() {
    $this->success(null, 'Auth API siap digunakan.');
}

    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();

        $user = new User($db);
        $this->authService = new AuthService($user);
    }

    public function create() {
        try {
            $input = $this->getJsonInput();

            if ($input === null) {
                $this->error('Data login tidak valid.', 400);
            }

            $user = $this->authService->login($input);

            $this->success($user, 'Login berhasil.');
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage(), 400);
        } catch (Exception $e) {
            $this->error($e->getMessage(), 401);
        }
    }
}
