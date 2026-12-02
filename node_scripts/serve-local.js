const { spawn } = require('node:child_process');
const { networkInterfaces } = require('node:os');
const path = require('node:path');

const projectRoot = path.resolve(__dirname, '..');
const wordpressRoot = path.resolve(projectRoot, '../../..');
const router = path.join(wordpressRoot, 'local-router.php');
const port = process.env.PORT || '8080';

const networkAddresses = Object.values(networkInterfaces())
	.flat()
	.filter((address) => address?.family === 'IPv4' && !address.internal);

const lanAddress = (
	networkAddresses.find((address) => address.address.startsWith('192.168.')) ||
	networkAddresses.find((address) => address.address.startsWith('10.')) ||
	networkAddresses.find((address) => /^172\.(1[6-9]|2\d|3[01])\./.test(address.address)) ||
	networkAddresses[0]
)?.address;

const localUrl = `http://${lanAddress || '127.0.0.1'}:${port}`;

console.log(`Local:  ${localUrl}`);
console.log(`Phone:  ${localUrl}`);
console.log(`Admin:  ${localUrl}/wp-login.php`);
console.log('Keep the terminal open. Press Ctrl+C to stop.');

const server = spawn(
	'php',
	[
		'-S',
		`0.0.0.0:${port}`,
		'-t',
		wordpressRoot,
		router,
	],
	{
		stdio: 'inherit',
		env: {
			...process.env,
			NITISVETA_LOCAL_URL: localUrl,
		},
	}
);

server.on('error', (error) => {
	console.error(`Unable to start PHP server: ${error.message}`);
	process.exit(1);
});

server.on('exit', (code, signal) => {
	process.exit(signal ? 0 : code ?? 1);
});

process.on('SIGINT', () => {
	server.kill('SIGINT');
});
