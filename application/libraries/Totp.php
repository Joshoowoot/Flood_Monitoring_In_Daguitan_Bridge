<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Totp
{
	private $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	public function generate_secret()
	{
		return $this->base32_encode(random_bytes(20));
	}

	public function verify($secret, $code, $time = NULL, $window = 1)
	{
		if ( ! preg_match('/^\d{6}$/', (string) $code))
		{
			return FALSE;
		}

		$key = $this->base32_decode($secret);
		if ($key === FALSE)
		{
			return FALSE;
		}

		$counter = (int) floor(($time === NULL ? time() : $time) / 30);
		foreach (array(0, 1, -1) as $offset)
		{
			if (abs($offset) > $window)
			{
				continue;
			}

			$matched_counter = $counter + $offset;
			if ($matched_counter < 0)
			{
				continue;
			}
			if (hash_equals($this->code_for_counter($key, $matched_counter), (string) $code))
			{
				return $matched_counter;
			}
		}

		return FALSE;
	}

	private function base32_encode($value)
	{
		$bits = '';
		for ($i = 0, $length = strlen($value); $i < $length; $i++)
		{
			$bits .= str_pad(decbin(ord($value[$i])), 8, '0', STR_PAD_LEFT);
		}

		$encoded = '';
		for ($i = 0, $length = strlen($bits); $i < $length; $i += 5)
		{
			$chunk = substr($bits, $i, 5);
			$chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
			$encoded .= $this->alphabet[bindec($chunk)];
		}

		return $encoded;
	}

	private function base32_decode($value)
	{
		$value = strtoupper((string) $value);
		if ($value === '' || ! preg_match('/^[A-Z2-7]+={0,6}$/', $value))
		{
			return FALSE;
		}

		$value = rtrim($value, '=');
		$bits = '';
		for ($i = 0, $length = strlen($value); $i < $length; $i++)
		{
			$index = strpos($this->alphabet, $value[$i]);
			if ($index === FALSE)
			{
				return FALSE;
			}
			$bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
		}

		$decoded = '';
		for ($i = 0, $length = strlen($bits) - (strlen($bits) % 8); $i < $length; $i += 8)
		{
			$decoded .= chr(bindec(substr($bits, $i, 8)));
		}

		return $decoded;
	}

	private function code_for_counter($key, $counter)
	{
		$high = (int) floor($counter / 4294967296);
		$low = $counter % 4294967296;
		$hash = hash_hmac('sha1', pack('N2', $high, $low), $key, TRUE);
		$offset = ord($hash[19]) & 0x0f;
		$binary = unpack('N', substr($hash, $offset, 4));
		$number = ($binary[1] & 0x7fffffff) % 1000000;

		return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
	}
}
